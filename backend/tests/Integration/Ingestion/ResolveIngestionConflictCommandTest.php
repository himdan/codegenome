<?php

declare(strict_types=1);

namespace App\Tests\Integration\Ingestion;

use Symfony\Component\Console\Command\Command;

final class ResolveIngestionConflictCommandTest extends IngestionTestCase
{
    public function testResolutionIsAuditedAndUnblocksRepository(): void
    {
        $repository = $this->fixtures->create('resolve');
        $this->fixtures->commitFile($repository, 'README.md', "one\n", 'first');
        $this->fixtures->commitFile($repository, 'second.txt', "second\n", 'second');
        $repositoryId = $this->registerRepository($repository);

        self::assertSame(Command::SUCCESS, $this->runIngestion($repositoryId)['exitCode']);
        $evidenceBefore = (int) $this->connection->fetchOne('SELECT COUNT(*) FROM commit_evidence');
        $conflictSha = (string) $this->connection->fetchOne('SELECT last_ingested_commit_sha FROM ingestion_watermark');

        $rewrittenHead = $this->fixtures->rewriteHead($repository);
        self::assertSame(Command::FAILURE, $this->runIngestion($repositoryId)['exitCode']);

        $resolve = $this->commandTester('app:repository:resolve-conflict');
        $exitCode = $resolve->execute([
            '--repository' => $repositoryId,
            '--actor' => 'maintainer@example.com',
            '--reason' => 'Force-push reviewed; rebaseline approved.',
            '--note' => 'Contacted repository owner.',
        ]);
        $result = $this->json($resolve->getDisplay());

        self::assertSame(Command::SUCCESS, $exitCode);
        self::assertSame($repositoryId, $result['repositoryId']);
        self::assertSame('active', $result['status']);
        self::assertTrue($result['conflictResolved']);
        self::assertSame('maintainer@example.com', $result['resolvedBy']);

        $resolution = $this->connection->fetchAssociative('SELECT * FROM ingestion_conflict_resolution');
        self::assertNotFalse($resolution);
        self::assertSame($repositoryId, $resolution['repository_id']);
        self::assertSame('maintainer@example.com', $resolution['actor']);
        self::assertSame('Force-push reviewed; rebaseline approved.', $resolution['reason']);
        self::assertSame($conflictSha, $resolution['previous_watermark_sha']);
        self::assertNotNull($resolution['resolved_at']);

        $repositoryRow = $this->connection->fetchAssociative(
            'SELECT * FROM repository_registration WHERE id = :id',
            ['id' => $repositoryId]
        );
        self::assertNotFalse($repositoryRow);
        self::assertSame('active', $repositoryRow['status']);
        self::assertSame(0, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM ingestion_watermark'));
        self::assertSame($evidenceBefore, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM commit_evidence'));

        $postResolution = $this->runIngestion($repositoryId);
        self::assertSame(Command::SUCCESS, $postResolution['exitCode']);
        self::assertSame('succeeded', $postResolution['status']);
        self::assertSame(2, ((array) $postResolution['counts'])['commitsDiscovered']);
        self::assertSame(1, ((array) $postResolution['counts'])['commitsIngested']);
        self::assertSame(1, ((array) $postResolution['counts'])['commitsSkipped']);

        $watermark = $this->connection->fetchAssociative('SELECT * FROM ingestion_watermark');
        self::assertNotFalse($watermark);
        self::assertSame($rewrittenHead, $watermark['last_ingested_commit_sha']);
        self::assertSame('active', $watermark['status']);
    }

    public function testResolutionRequiresActorAndReason(): void
    {
        $repository = $this->fixtures->create('resolve-validation');
        $this->fixtures->commitFile($repository, 'README.md', "one\n", 'first');
        $repositoryId = $this->registerRepository($repository);

        $resolve = $this->commandTester('app:repository:resolve-conflict');

        self::assertSame(Command::INVALID, $resolve->execute(['--repository' => $repositoryId, '--reason' => 'why']));
        self::assertStringContainsString('--actor is required', $resolve->getDisplay());

        self::assertSame(Command::INVALID, $resolve->execute(['--repository' => $repositoryId, '--actor' => 'operator']));
        self::assertStringContainsString('--reason is required', $resolve->getDisplay());
    }

    public function testResolutionFailsForRepositoryThatIsNotConflicted(): void
    {
        $repository = $this->fixtures->create('resolve-noop');
        $this->fixtures->commitFile($repository, 'README.md', "one\n", 'first');
        $repositoryId = $this->registerRepository($repository);

        $resolve = $this->commandTester('app:repository:resolve-conflict');
        $exitCode = $resolve->execute([
            '--repository' => $repositoryId,
            '--actor' => 'operator',
            '--reason' => 'not needed',
        ]);

        self::assertSame(Command::FAILURE, $exitCode);
        self::assertStringContainsString('not in conflict state', $resolve->getDisplay());
        self::assertSame(0, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM ingestion_conflict_resolution'));
    }
}
