<?php

declare(strict_types=1);

namespace App\Tests\Integration\Ingestion;

use Symfony\Component\Console\Command\Command;

final class IngestionFailureSafetyTest extends IngestionTestCase
{
    public function testUnreachableSourceFailsWithSafeActionableDiagnostics(): void
    {
        $repositoryId = $this->registerRepository('/srv/codegenome/does-not-exist');

        $result = $this->runIngestion($repositoryId);

        self::assertSame(Command::FAILURE, $result['exitCode']);
        self::assertSame('failed', $result['status']);
        $error = (array) $result['error'];
        self::assertSame('source_unreachable', $error['category']);
        self::assertStringContainsString('does not exist or is not a directory', (string) $error['message']);
        self::assertSame(0, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM commit_evidence'));
        self::assertSame(0, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM file_change_evidence'));

        $runRow = $this->connection->fetchAssociative('SELECT * FROM ingestion_run WHERE id = :id', ['id' => $result['runId']]);
        self::assertNotFalse($runRow);
        self::assertSame('failed', $runRow['status']);
        self::assertSame('source_unreachable', $runRow['error_category']);
        self::assertNotSame('', $runRow['safe_error_message']);
        self::assertNotNull($runRow['started_at']);
        self::assertNotNull($runRow['finished_at']);
    }

    public function testStatusCommandExposesLastErrorSummaryWithoutSecrets(): void
    {
        $repositoryId = $this->registerRepository('/srv/codegenome/does-not-exist');
        $result = $this->runIngestion($repositoryId);

        $tester = $this->commandTester('app:ingestion:status');
        self::assertSame(Command::SUCCESS, $tester->execute(['--repository' => $repositoryId]));
        $status = $this->json($tester->getDisplay());

        $repository = (array) $status['repository'];
        self::assertSame('active', $repository['status']);

        $lastRun = (array) $status['last_run'];
        self::assertSame('failed', $lastRun['status']);
        self::assertSame('source_unreachable', $lastRun['error_category']);

        $summary = (array) $status['last_error_summary'];
        self::assertSame('source_unreachable', $summary['category']);
        self::assertStringContainsString('does not exist', (string) $summary['message']);
        self::assertStringNotContainsString('password', strtolower((string) $summary['message']));
        self::assertSame($result['runId'], $lastRun['id']);
    }

    public function testFailureDoesNotCorruptPriorSuccessfulEvidence(): void
    {
        $repository = $this->fixtures->create('failure-preserves');
        $head = $this->fixtures->commitFile($repository, 'README.md', "stable\n", 'stable commit');
        $repositoryId = $this->registerRepository($repository);

        self::assertSame(Command::SUCCESS, $this->runIngestion($repositoryId)['exitCode']);
        $commitCount = (int) $this->connection->fetchOne('SELECT COUNT(*) FROM commit_evidence');

        $this->fixtures->remove($repository);
        $failure = $this->runIngestion($repositoryId);

        self::assertSame(Command::FAILURE, $failure['exitCode']);
        self::assertSame('source_unreachable', ((array) $failure['error'])['category']);
        self::assertSame($commitCount, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM commit_evidence'));

        $watermark = $this->connection->fetchAssociative('SELECT * FROM ingestion_watermark');
        self::assertNotFalse($watermark);
        self::assertSame($head, $watermark['last_ingested_commit_sha']);
        self::assertSame('active', $watermark['status']);
    }

    public function testNonGitDirectoryFailsInsteadOfClaimingEmptySuccess(): void
    {
        $directory = sys_get_temp_dir() . '/codegenome-not-git-' . bin2hex(random_bytes(4));
        mkdir($directory, 0775, true);

        try {
            $repositoryId = $this->registerRepository($directory);
            $result = $this->runIngestion($repositoryId);

            self::assertSame(Command::FAILURE, $result['exitCode']);
            self::assertSame('failed', $result['status']);
            self::assertSame('source_unreachable', ((array) $result['error'])['category']);
            self::assertStringContainsString('not a git repository', strtolower((string) ((array) $result['error'])['message']));
            self::assertSame(0, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM ingestion_watermark'));
        } finally {
            rmdir($directory);
        }
    }

    public function testWatermarkFailureRollsBackEvidenceAndFailsRun(): void
    {
        $repository = $this->fixtures->create('atomic-watermark');
        $this->fixtures->commitFile($repository, 'README.md', "one\n", 'first');
        $repositoryId = $this->registerRepository($repository);

        $this->connection->executeStatement("CREATE FUNCTION fail_watermark() RETURNS trigger AS \$\$ BEGIN RAISE EXCEPTION 'db down'; END; \$\$ LANGUAGE plpgsql");
        $this->connection->executeStatement('CREATE TRIGGER fail_watermark BEFORE INSERT ON ingestion_watermark FOR EACH ROW EXECUTE FUNCTION fail_watermark()');

        try {
            $result = $this->runIngestion($repositoryId);

            self::assertSame(Command::FAILURE, $result['exitCode']);
            self::assertSame('failed', $result['status']);
            self::assertSame('internal', ((array) $result['error'])['category']);
            self::assertSame(0, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM commit_evidence'));
            self::assertSame(0, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM ingestion_watermark'));
            self::assertSame('failed', (string) $this->connection->fetchOne('SELECT status FROM ingestion_run'));
        } finally {
            $this->connection->executeStatement('DROP TRIGGER IF EXISTS fail_watermark ON ingestion_watermark');
            $this->connection->executeStatement('DROP FUNCTION IF EXISTS fail_watermark()');
        }
    }

    public function testUnexpectedFailureMarksRunFailed(): void
    {
        $repository = $this->fixtures->create('unexpected-failure');
        $this->fixtures->commitFile($repository, 'README.md', "one\n", 'first');
        $repositoryId = $this->registerRepository($repository);

        $this->connection->executeStatement("CREATE FUNCTION fail_resolution() RETURNS trigger AS \$\$ BEGIN IF NEW.resolved_scope_ref = 'refs/heads/main' THEN RAISE EXCEPTION 'db down'; END IF; RETURN NEW; END; \$\$ LANGUAGE plpgsql");
        $this->connection->executeStatement('CREATE TRIGGER fail_resolution BEFORE UPDATE ON ingestion_run FOR EACH ROW EXECUTE FUNCTION fail_resolution()');

        try {
            $result = $this->runIngestion($repositoryId);

            self::assertSame(Command::FAILURE, $result['exitCode']);
            self::assertSame('failed', $result['status']);
            self::assertSame('internal', ((array) $result['error'])['category']);
            $run = $this->connection->fetchAssociative('SELECT status, finished_at FROM ingestion_run');
            self::assertNotFalse($run);
            self::assertSame('failed', $run['status']);
            self::assertNotNull($run['finished_at']);
        } finally {
            $this->connection->executeStatement('DROP TRIGGER IF EXISTS fail_resolution ON ingestion_run');
            $this->connection->executeStatement('DROP FUNCTION IF EXISTS fail_resolution()');
        }
    }
}
