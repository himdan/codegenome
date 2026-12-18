<?php

declare(strict_types=1);

namespace App\Tests\Integration\Analysis;

final class ReanalysisTest extends AnalysisTestCase
{
    public function testProfileDriftEnqueuesOnceAndWorkerReanalyzes(): void
    {
        $repository = $this->fixtures->create('re-schedule');
        $this->fixtures->commitSources($repository, ['src/A.php' => "<?php\nfunction a() { return 1; }\n"]);
        $repositoryId = $this->registerAndIngest($repository);
        $first = $this->analyze($repositoryId);
        self::assertSame('succeeded', $first['status']);
        $profileId = (string) $first['profileId'];

        $noDrift = $this->scheduleReanalysis();
        self::assertSame(0, $noDrift['jobs_enqueued']);

        $this->connection->executeStatement('UPDATE analysis_watermark SET profile_id = :p', ['p' => 'ap_drifted']);

        $scheduled = $this->scheduleReanalysis();
        self::assertSame(1, $scheduled['jobs_enqueued']);
        self::assertSame($profileId, $scheduled['profile_id']);
        self::assertSame($first['profileFingerprint'], $scheduled['profile_fingerprint']);

        $again = $this->scheduleReanalysis();
        self::assertSame(0, $again['jobs_enqueued']);
        self::assertSame(1, $again['jobs_already_pending']);

        $job = $this->connection->fetchAssociative('SELECT * FROM analysis_reanalysis_job');
        self::assertNotFalse($job);
        self::assertSame('pending', $job['status']);
        self::assertSame($repositoryId, $job['repository_id']);
        self::assertSame('default_branch_head', $job['scope_ref']);
        self::assertSame('scheduler', $job['requested_by']);

        $worked = $this->workReanalysis();
        self::assertSame(1, $worked['jobs_claimed']);
        self::assertSame(1, $worked['jobs_succeeded']);
        self::assertSame(0, $worked['jobs_failed']);

        $job = $this->connection->fetchAssociative('SELECT * FROM analysis_reanalysis_job WHERE id = :id', ['id' => $job['id']]);
        self::assertNotFalse($job);
        self::assertSame('done', $job['status']);
        self::assertNotNull($job['analysis_run_id']);

        $run = $this->connection->fetchAssociative('SELECT * FROM analysis_run WHERE id = :id', ['id' => $job['analysis_run_id']]);
        self::assertNotFalse($run);
        self::assertSame('succeeded', $run['status']);
        self::assertSame('scheduled', $run['trigger_type']);
        self::assertSame('asynchronous', $run['execution_mode']);
        self::assertSame('full', $run['analysis_mode']);

        $watermark = $this->connection->fetchAssociative('SELECT * FROM analysis_watermark WHERE repository_id = :id', ['id' => $repositoryId]);
        self::assertNotFalse($watermark);
        self::assertSame($profileId, $watermark['profile_id']);

        $after = $this->scheduleReanalysis();
        self::assertSame(0, $after['jobs_enqueued']);
    }

    public function testStaleRunningJobIsReclaimed(): void
    {
        $repository = $this->fixtures->create('re-stale');
        $this->fixtures->commitSources($repository, ['src/A.php' => "<?php\nfunction a() { return 1; }\n"]);
        $repositoryId = $this->registerAndIngest($repository);
        $this->analyze($repositoryId);
        $this->connection->executeStatement('UPDATE analysis_watermark SET profile_id = :p', ['p' => 'ap_drifted']);
        $this->scheduleReanalysis();

        // Simulate a worker that died before completing the job.
        $this->connection->executeStatement(
            "UPDATE analysis_reanalysis_job SET status = 'running', attempts = 1, claimed_at = NOW() - INTERVAL '1 hour'"
        );

        $worked = $this->workReanalysis();
        self::assertSame(1, $worked['jobs_claimed']);
        self::assertSame(1, $worked['jobs_succeeded']);

        $job = $this->connection->fetchAssociative('SELECT * FROM analysis_reanalysis_job');
        self::assertNotFalse($job);
        self::assertSame('done', $job['status']);
        self::assertSame(2, (int) $job['attempts']);
        self::assertNotNull($job['analysis_run_id']);
    }

    public function testFailedJobRetriesWithBackoffAndDeadLetters(): void
    {
        $repository = $this->fixtures->create('re-retry');
        $this->fixtures->commitSources($repository, ['src/A.php' => "<?php\nfunction a() { return 1; }\n"]);
        $repositoryId = $this->registerAndIngest($repository);
        $this->analyze($repositoryId);
        $this->connection->executeStatement('UPDATE analysis_watermark SET profile_id = :p', ['p' => 'ap_drifted']);
        $this->scheduleReanalysis();

        // Force a safe, reproducible failure: the job points at a repository that no longer exists.
        $this->connection->executeStatement('UPDATE analysis_reanalysis_job SET repository_id = :id', ['id' => 'missing-repository']);

        $first = $this->workReanalysis();
        self::assertSame(1, $first['jobs_failed']);
        $job = $this->connection->fetchAssociative('SELECT * FROM analysis_reanalysis_job');
        self::assertNotFalse($job);
        self::assertSame('pending', $job['status']);
        self::assertSame(1, (int) $job['attempts']);
        self::assertSame('not_ingested', $job['error_category']);
        self::assertStringNotContainsString('/tmp/', (string) $job['safe_error_message']);

        // Backoff keeps the job out of the next claim.
        self::assertSame(0, $this->workReanalysis()['jobs_claimed']);

        for ($attempt = 2; $attempt <= 3; $attempt++) {
            $this->connection->executeStatement(
                'UPDATE analysis_reanalysis_job SET not_before = NOW() - INTERVAL \'1 second\' WHERE id = :id',
                ['id' => $job['id']]
            );
            $result = $this->workReanalysis();
            self::assertSame(1, $result['jobs_failed']);
            $job = $this->connection->fetchAssociative('SELECT * FROM analysis_reanalysis_job WHERE id = :id', ['id' => $job['id']]);
            self::assertNotFalse($job);
            self::assertSame($attempt, (int) $job['attempts']);
        }
        self::assertSame('dead_letter', $job['status']);
        self::assertNotNull($job['finished_at']);
    }
}
