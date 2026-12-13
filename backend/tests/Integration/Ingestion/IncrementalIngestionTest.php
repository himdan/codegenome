<?php

declare(strict_types=1);

namespace App\Tests\Integration\Ingestion;

use Symfony\Component\Console\Command\Command;

final class IncrementalIngestionTest extends IngestionTestCase
{
    public function testReRunIsIdempotentAndIncrementalRunIngestsOnlyNewCommits(): void
    {
        $repository = $this->fixtures->create('incremental');
        $this->fixtures->commitFile($repository, 'README.md', "one\n", 'first');
        $repositoryId = $this->registerRepository($repository);

        $initial = $this->runIngestion($repositoryId);
        self::assertSame(Command::SUCCESS, $initial['exitCode']);
        self::assertSame('succeeded', $initial['status']);
        self::assertSame(1, ((array) $initial['counts'])['commitsIngested']);

        $rerun = $this->runIngestion($repositoryId);
        self::assertSame(Command::SUCCESS, $rerun['exitCode']);
        self::assertSame('succeeded', $rerun['status']);
        self::assertSame(0, ((array) $rerun['counts'])['commitsDiscovered']);
        self::assertSame(0, ((array) $rerun['counts'])['commitsIngested']);
        self::assertSame(1, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM commit_evidence'));
        self::assertSame(1, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM file_change_evidence'));

        $newSha = $this->fixtures->commitFile($repository, 'README.md', "one\ntwo\n", 'second');

        $incremental = $this->runIngestion($repositoryId);
        self::assertSame(Command::SUCCESS, $incremental['exitCode']);
        self::assertSame('succeeded', $incremental['status']);
        self::assertSame(1, ((array) $incremental['counts'])['commitsDiscovered']);
        self::assertSame(1, ((array) $incremental['counts'])['commitsIngested']);
        self::assertSame(0, ((array) $incremental['counts'])['commitsSkipped']);
        self::assertSame(2, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM commit_evidence'));

        $watermark = $this->connection->fetchAssociative('SELECT * FROM ingestion_watermark');
        self::assertNotFalse($watermark);
        self::assertSame($newSha, $watermark['last_ingested_commit_sha']);
        self::assertSame(1, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM ingestion_watermark'));
    }

    public function testRepeatedRunOnUnchangedRepositoryKeepsEvidenceRowsStable(): void
    {
        $repository = $this->fixtures->create('idempotent');
        $this->fixtures->commitFile($repository, 'a.txt', "a\n", 'first');
        $this->fixtures->commitFile($repository, 'b.txt', "b\n", 'second');
        $repositoryId = $this->registerRepository($repository);

        self::assertSame(Command::SUCCESS, $this->runIngestion($repositoryId)['exitCode']);
        $commits = (int) $this->connection->fetchOne('SELECT COUNT(*) FROM commit_evidence');
        $files = (int) $this->connection->fetchOne('SELECT COUNT(*) FROM file_change_evidence');

        for ($attempt = 0; $attempt < 2; $attempt++) {
            $result = $this->runIngestion($repositoryId);
            self::assertSame(Command::SUCCESS, $result['exitCode']);
            self::assertSame(0, ((array) $result['counts'])['commitsIngested']);
        }

        self::assertSame($commits, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM commit_evidence'));
        self::assertSame($files, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM file_change_evidence'));
    }
}
