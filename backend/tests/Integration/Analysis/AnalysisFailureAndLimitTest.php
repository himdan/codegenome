<?php

declare(strict_types=1);

namespace App\Tests\Integration\Analysis;

final class AnalysisFailureAndLimitTest extends AnalysisTestCase
{
    public function testHistoryRewriteIsRejectedWithoutPersistingPartialEvidence(): void
    {
        $repository = $this->fixtures->create('rewrite');
        $this->fixtures->commitFile($repository, 'base.txt', "base\n", 'base');
        $this->fixtures->commitFile($repository, 'src/A.php', "<?php\nfunction a() { return 1; }\n", 'add analyzed file');
        $repositoryId = $this->registerAndIngest($repository);
        $first = $this->analyze($repositoryId);
        self::assertSame('succeeded', $first['status']);
        $commitsAfterFirst = (int) $this->connection->fetchOne('SELECT COUNT(*) FROM analysis_commit');

        // Rewrite the analyzed commit: the new head is real but no longer descends from it.
        $this->fixtures->getGit()->rewriteHead($repository);
        $newHead = $this->fixtures->getGit()->headSha($repository);
        $this->connection->executeStatement(
            'UPDATE ingestion_watermark SET last_ingested_commit_sha = :sha',
            ['sha' => $newHead]
        );

        $blocked = $this->analyze($repositoryId);
        self::assertSame('failed', $blocked['status']);
        self::assertSame('history_rewrite', $blocked['error']['category']);
        self::assertSame($commitsAfterFirst, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM analysis_commit'));
    }

    public function testUnregisteredRepositoryFailsWithSafeError(): void
    {
        $result = $this->analyze('does-not-exist');

        self::assertSame('failed', $result['status']);
        self::assertSame('not_ingested', $result['error']['category']);
        $serialized = json_encode($result, JSON_THROW_ON_ERROR);
        self::assertStringNotContainsString('stack trace', strtolower($serialized));
        self::assertStringNotContainsString('/tmp/', $serialized);
    }

    public function testFailedRunLeavesNoFileOrEntityEvidence(): void
    {
        $repository = $this->fixtures->create('failure-clean');
        $this->fixtures->commitSources($repository, ['src/A.php' => "<?php\nfunction a() { return 1; }\n"]);
        $repositoryId = $this->registerAndIngest($repository);
        $this->analyze($repositoryId);

        $beforeFiles = (int) $this->connection->fetchOne('SELECT COUNT(*) FROM file_analysis');
        $beforeEntities = (int) $this->connection->fetchOne('SELECT COUNT(*) FROM structural_entity');

        // A scope with no ingested watermark fails early and must not create evidence.
        $failed = $this->analyze($repositoryId, ['--scope' => 'unknown_scope']);
        self::assertSame('failed', $failed['status']);
        self::assertSame('ingestion_evidence_missing', $failed['error']['category']);

        self::assertSame($beforeFiles, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM file_analysis'));
        self::assertSame($beforeEntities, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM structural_entity'));
    }
}
