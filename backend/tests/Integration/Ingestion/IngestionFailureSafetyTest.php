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
}
