<?php

declare(strict_types=1);

namespace App\Tests\Integration\Ingestion;

use Symfony\Component\Console\Command\Command;

final class IngestionConflictAndLimitTest extends IngestionTestCase
{
    public function testCommitLimitFailsWithoutPersistingPartialEvidence(): void
    {
        $repository = $this->fixtures->create('limit');
        $this->fixtures->commitFile($repository, 'a.txt', "a\n", 'first');
        $this->fixtures->commitFile($repository, 'b.txt', "b\n", 'second');
        $repositoryId = $this->registerRepository($repository);

        $result = $this->runIngestion($repositoryId, ['--max-commits' => '1']);

        self::assertSame(Command::FAILURE, $result['exitCode']);
        self::assertSame('failed', $result['status']);
        $error = (array) $result['error'];
        self::assertSame('limit_exceeded', $error['category']);
        self::assertStringContainsString('configured maximum is 1', (string) $error['message']);
        self::assertSame(0, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM commit_evidence'));
        self::assertSame(0, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM file_change_evidence'));
        self::assertSame(0, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM ingestion_watermark'));
    }

    public function testHistoryRewriteMarksConflictAndBlocksIncrementalIngestion(): void
    {
        $repository = $this->fixtures->create('rewrite');
        $this->fixtures->commitFile($repository, 'README.md', "one\n", 'first');
        $this->fixtures->commitFile($repository, 'second.txt', "second\n", 'second');
        $repositoryId = $this->registerRepository($repository);

        self::assertSame(Command::SUCCESS, $this->runIngestion($repositoryId)['exitCode']);
        $evidenceBefore = (int) $this->connection->fetchOne('SELECT COUNT(*) FROM commit_evidence');

        $rewrittenHead = $this->fixtures->rewriteHead($repository);

        $conflict = $this->runIngestion($repositoryId);
        self::assertSame(Command::FAILURE, $conflict['exitCode']);
        self::assertSame('failed', $conflict['status']);
        self::assertTrue($conflict['conflictDetected']);
        self::assertSame('conflict', ((array) $conflict['error'])['category']);

        $repositoryRow = $this->connection->fetchAssociative(
            'SELECT * FROM repository_registration WHERE id = :id',
            ['id' => $repositoryId]
        );
        self::assertNotFalse($repositoryRow);
        self::assertSame('conflict', $repositoryRow['status']);

        $watermark = $this->connection->fetchAssociative('SELECT * FROM ingestion_watermark');
        self::assertNotFalse($watermark);
        self::assertSame('conflict', $watermark['status']);
        self::assertSame($evidenceBefore, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM commit_evidence'));

        $runCount = (int) $this->connection->fetchOne('SELECT COUNT(*) FROM ingestion_run');
        $blocked = $this->runIngestion($repositoryId);

        self::assertSame(Command::FAILURE, $blocked['exitCode']);
        self::assertTrue($blocked['conflictDetected']);
        self::assertSame('conflict_state', ((array) $blocked['error'])['category']);
        self::assertSame($runCount, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM ingestion_run'));
        self::assertSame($rewrittenHead, trim((string) $this->fixtures->headSha($repository)));
        self::assertSame($evidenceBefore, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM commit_evidence'));
    }

    public function testRuntimeLimitIsEnforcedOutsideCommitLoop(): void
    {
        $repository = $this->fixtures->create('runtime-limit');
        $repositoryId = $this->registerRepository($repository);

        $this->connection->executeStatement("CREATE FUNCTION slow_resolution() RETURNS trigger AS \$\$ BEGIN IF OLD.status = 'running' AND NEW.status = 'running' THEN PERFORM pg_sleep(1.2); END IF; RETURN NEW; END; \$\$ LANGUAGE plpgsql");
        $this->connection->executeStatement('CREATE TRIGGER slow_resolution BEFORE UPDATE ON ingestion_run FOR EACH ROW EXECUTE FUNCTION slow_resolution()');

        try {
            $result = $this->runIngestion($repositoryId, ['--max-runtime-seconds' => '1']);

            self::assertSame(Command::FAILURE, $result['exitCode']);
            self::assertSame('limit_exceeded', ((array) $result['error'])['category']);
            self::assertSame('failed', (string) $this->connection->fetchOne('SELECT status FROM ingestion_run'));
        } finally {
            $this->connection->executeStatement('DROP TRIGGER IF EXISTS slow_resolution ON ingestion_run');
            $this->connection->executeStatement('DROP FUNCTION IF EXISTS slow_resolution()');
        }
    }
}
