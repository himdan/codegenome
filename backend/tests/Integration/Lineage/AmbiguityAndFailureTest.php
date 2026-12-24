<?php

declare(strict_types=1);

namespace App\Tests\Integration\Lineage;

final class AmbiguityAndFailureTest extends LineageTestCase
{
    public function testAmbiguousMatchIsExplicitAndNotSilent(): void
    {
        $repo = $this->fixtures->create('lineage-amb');
        $this->fixtures->commitAll($repo, [
            'src/A.php' => "<?php\nfunction h(): int { return 1; }\n",
            'src/B.php' => "<?php\nfunction h(): int { return 1; }\n",
        ], 'c1');

        // Remove both, add one identical function at a new path => two equally-plausible parents.
        $rm = new \Symfony\Component\Process\Process(['git', '-C', $repo, 'rm', '-q', '--', 'src/A.php', 'src/B.php']);
        $rm->mustRun();
        $abs = $repo . '/lib/C.php';
        if (!is_dir(dirname($abs))) {
            mkdir(dirname($abs), 0775, true);
        }
        file_put_contents($abs, "<?php\nfunction h(): int { return 1; }\n");
        $add = new \Symfony\Component\Process\Process(['git', '-C', $repo, 'add', '--', 'lib/C.php']);
        $add->mustRun();
        (new \Symfony\Component\Process\Process(['git', '-C', $repo, '-c', 'user.name=Fixture Author', '-c', 'user.email=fixture@example.com', 'commit', '-q', '-m', 'ambiguous']))->mustRun();
        $sha2 = trim((new \Symfony\Component\Process\Process(['git', '-C', $repo, 'rev-parse', 'HEAD']))->mustRun()->getOutput());

        $repositoryId = $this->registerAndIngest($repo);
        $this->analyze($repositoryId);
        $this->runLineage($repositoryId);

        $events = $this->lineageStatus($repositoryId, ['--commit' => $sha2])['events'];
        $ambiguous = null;
        foreach ($events as $event) {
            if (($event['event_type'] ?? null) === 'ambiguous') {
                $ambiguous = $event;
            }
        }

        self::assertNotNull($ambiguous, 'expected ambiguous event');
        self::assertSame('probabilistic', $ambiguous['evidence_type']);
        self::assertIsArray($ambiguous['candidates']);
        self::assertCount(2, $ambiguous['candidates']);
        self::assertSame('h', $ambiguous['target_qualified_name']);

        // no silent definitive move/rename created for the ambiguous target
        foreach ($events as $event) {
            if (($event['target_qualified_name'] ?? null) === 'h') {
                self::assertContains($event['event_type'], ['ambiguous']);
            }
        }

        // both sources recorded as deleted (not silently reassigned)
        $deleted = array_values(array_filter($events, static fn (array $e): bool => ($e['event_type'] ?? null) === 'deleted'));
        self::assertCount(2, $deleted);
    }

    public function testRunWithoutAnalysisIsPreconditionError(): void
    {
        $repo = $this->fixtures->create('lineage-pre');
        $this->fixtures->commitSources($repo, [
            'src/A.php' => "<?php\nfunction a(): int { return 1; }\n",
        ], 'c1');
        $repositoryId = $this->registerAndIngest($repo);

        $result = $this->runLineage($repositoryId);
        self::assertArrayHasKey('error', $result);
        self::assertSame('precondition', $result['error']['category']);

        $status = $this->lineageStatus($repositoryId);
        self::assertNull($status['lineage_watermark_commit_sha']);
        self::assertSame([], $status['events']);
    }

    public function testStatusMarksPendingWhenAnalysisAheadOfLineage(): void
    {
        $repo = $this->fixtures->create('lineage-pending');
        $this->fixtures->commitSources($repo, [
            'src/A.php' => "<?php\nfunction a(): int { return 1; }\n",
        ], 'c1');
        $repositoryId = $this->registerAndIngest($repo);
        $this->analyze($repositoryId);
        $this->runLineage($repositoryId);

        $status = $this->lineageStatus($repositoryId);
        self::assertFalse($status['pending']);

        $this->fixtures->commitSources($repo, [
            'src/A.php' => "<?php\nfunction a(): int { return 2; }\n",
        ], 'c2');
        $this->commandTester('app:ingestion:run')->execute(['--repository' => $repositoryId]);
        $this->analyze($repositoryId);

        $status2 = $this->lineageStatus($repositoryId);
        self::assertTrue($status2['pending']);
        self::assertNotSame($status2['analysis_watermark_commit_sha'], $status2['lineage_watermark_commit_sha']);
    }

    public function testUnlinkedWhenNoReliableCandidate(): void
    {
        $repo = $this->fixtures->create('lineage-unlinked');
        $this->fixtures->commitSources($repo, [
            'src/A.php' => "<?php\nfunction alpha(): int { return 1; }\n",
        ], 'c1');
        $sha2 = $this->fixtures->commitSources($repo, [
            'src/B.php' => "<?php\nclass TotallyDifferent { public function run(): string { \$x = 0; if (\$x > 0) { return 'x'; } return 'y'; } }\n",
        ], 'c2');
        // remove old file
        $this->fixtures->deleteAndCommit($repo, 'src/A.php', 'delete-a');

        $repositoryId = $this->registerAndIngest($repo);
        $this->analyze($repositoryId);
        $this->runLineage($repositoryId);

        $events = $this->lineageStatus($repositoryId, ['--commit' => $sha2])['events'];
        $types = array_column($events, 'event_type');
        // new unrelated entity should not be silently linked to alpha
        foreach ($events as $event) {
            $name = (string) ($event['target_qualified_name'] ?? '');
            if ($name === 'TotallyDifferent::run' || $name === 'TotallyDifferent') {
                self::assertContains($event['event_type'], ['unlinked', 'created']);
                if ($event['event_type'] === 'unlinked') {
                    self::assertSame('unknown', $event['evidence_type']);
                    self::assertSame(0.0, (float) $event['confidence']);
                }
            }
        }
        self::assertNotContains('moved', $types);
        self::assertNotContains('renamed', $types);
    }

    public function testUnlinkedEventCountIsReported(): void
    {
        $repo = $this->fixtures->create('lineage-unlinked-count');
        $this->fixtures->commitSources($repo, [
            'src/A.php' => "<?php\nfunction alpha(int \$x): int { if (\$x > 0) { return 1; } return 0; }\n",
        ], 'c1');
        $sha2 = $this->fixtures->moveAndReplace($repo, 'src/A.php', 'src/B.php', "<?php\nfunction beta(int \$x): int { if (\$x > 0) { return 1; } if (\$x < 0) { return -1; } return 0; }\n", 'replace');

        $repositoryId = $this->registerAndIngest($repo);
        $this->analyze($repositoryId);
        $run = $this->runLineage($repositoryId);

        $events = $this->lineageStatus($repositoryId, ['--commit' => $sha2])['events'];
        $unlinked = array_values(array_filter($events, static fn (array $e): bool => $e['event_type'] === 'unlinked'));
        self::assertNotEmpty($unlinked);
        self::assertSame(count($unlinked), $run['unlinked_events']);
        self::assertSame('unknown', $unlinked[0]['evidence_type']);
        self::assertSame(0.0, (float) $unlinked[0]['confidence']);
    }

    public function testDuplicateRunIsReportedAsConflict(): void
    {
        $repo = $this->fixtures->create('lineage-conflict');
        $this->fixtures->commitSources($repo, [
            'src/A.php' => "<?php\nfunction alpha(): int { return 1; }\n",
        ], 'c1');
        $repositoryId = $this->registerAndIngest($repo);
        $this->analyze($repositoryId);
        self::assertSame('complete', $this->runLineage($repositoryId)['status']);

        $this->connection->executeStatement('DELETE FROM lineage_watermark');
        $result = $this->runLineage($repositoryId);
        self::assertSame('conflict', $result['error']['category']);
    }

    public function testInterruptedRunDoesNotBlockRetry(): void
    {
        $repo = $this->fixtures->create('lineage-interrupted');
        $this->fixtures->commitSources($repo, [
            'src/A.php' => "<?php\nfunction alpha(): int { return 1; }\n",
        ], 'c1');
        $repositoryId = $this->registerAndIngest($repo);
        $this->analyze($repositoryId);

        $this->connection->executeStatement("CREATE FUNCTION fail_lineage_event() RETURNS trigger AS \$\$ BEGIN RAISE EXCEPTION 'boom'; END; \$\$ LANGUAGE plpgsql");
        $this->connection->executeStatement('CREATE TRIGGER fail_lineage_event BEFORE INSERT ON lineage_event FOR EACH ROW EXECUTE FUNCTION fail_lineage_event()');
        self::assertSame('runtime', $this->runLineage($repositoryId)['error']['category']);
        self::assertSame(0, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM lineage_run'));

        $this->connection->executeStatement('DROP TRIGGER fail_lineage_event ON lineage_event');
        $this->connection->executeStatement('DROP FUNCTION fail_lineage_event()');
        self::assertSame('complete', $this->runLineage($repositoryId)['status']);
    }

    public function testLineageUsesLatestAnalysisRunCommitMetadata(): void
    {
        $repo = $this->fixtures->create('lineage-latest-run');
        $this->fixtures->commitSources($repo, [
            'src/A.php' => "<?php\nfunction alpha(): int { return 1; }\n",
        ], 'c1');
        $repositoryId = $this->registerAndIngest($repo);
        $this->analyze($repositoryId);
        $this->connection->executeStatement("UPDATE analysis_run SET created_at = '2020-01-01 00:00:00+00'");
        $this->analyze($repositoryId, ['--mode' => 'full']);

        $latestRunId = (string) $this->connection->fetchOne(
            'SELECT ac.analysis_run_id FROM analysis_commit ac JOIN analysis_run ar ON ar.id = ac.analysis_run_id ORDER BY ar.created_at DESC LIMIT 1',
        );
        $adapter = new \App\Lineage\Infrastructure\Analysis\AnalysisEvidenceAdapter($this->connection);
        $profileId = (string) $this->connection->fetchOne('SELECT id FROM analysis_profile LIMIT 1');
        $commits = $adapter->listAnalyzedCommits($repositoryId, $profileId);

        self::assertCount(1, $commits);
        self::assertSame($latestRunId, (string) $commits[0]['analysis_run_id']);
    }

    public function testFullReanalysisDoesNotDuplicateLineageRecords(): void
    {
        $repo = $this->fixtures->create('lineage-reanalyze');
        $this->fixtures->commitSources($repo, [
            'src/A.php' => "<?php\nfunction alpha(): int { return 1; }\n",
        ], 'c1');
        $repositoryId = $this->registerAndIngest($repo);
        $this->analyze($repositoryId);
        $this->analyze($repositoryId, ['--mode' => 'full']);

        $run = $this->runLineage($repositoryId);
        self::assertSame('complete', $run['status']);
        self::assertSame(1, $run['commits_scanned']);
        self::assertSame(1, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM lineage_entity'));
    }
}
