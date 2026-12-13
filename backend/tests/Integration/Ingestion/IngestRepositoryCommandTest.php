<?php

declare(strict_types=1);

namespace App\Tests\Integration\Ingestion;

use Symfony\Component\Console\Command\Command;

final class IngestRepositoryCommandTest extends DatabaseTestCase
{
    private FixtureGitRepositoryFactory $fixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fixtures = new FixtureGitRepositoryFactory();
    }

    protected function tearDown(): void
    {
        $this->fixtures->cleanup();
        parent::tearDown();
    }

    public function testInitialIngestionCapturesCommitAndFileEvidence(): void
    {
        $repository = $this->fixtures->create('initial');
        $firstSha = $this->fixtures->commitFile($repository, 'README.md', "hello world\n", 'initial commit');
        $secondSha = $this->fixtures->commitFile($repository, 'src/App.php', "<?php\n", 'add application file');
        $repositoryId = $this->registerRepository($repository, 'Initial Repo');

        $tester = $this->commandTester('app:ingestion:run');
        $exitCode = $tester->execute(['--repository' => $repositoryId]);
        $result = $this->json($tester->getDisplay());

        self::assertSame(Command::SUCCESS, $exitCode);
        self::assertSame('succeeded', $result['status']);
        self::assertFalse($result['conflictDetected']);
        $counts = (array) $result['counts'];
        self::assertSame(2, $counts['commitsDiscovered']);
        self::assertSame(2, $counts['commitsIngested']);
        self::assertSame(2, $counts['fileChangesDiscovered']);
        self::assertSame(2, $counts['fileChangesIngested']);
        self::assertSame('refs/heads/main', $result['resolvedScopeRef']);
        self::assertSame($secondSha, $result['resolvedHeadSha']);

        $runId = (string) $result['runId'];
        self::assertSame(2, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM commit_evidence'));
        self::assertSame(2, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM file_change_evidence'));

        $commitRows = $this->connection->fetchAllAssociative('SELECT * FROM commit_evidence ORDER BY committed_at_utc ASC');
        self::assertSame([$firstSha, $secondSha], array_column($commitRows, 'commit_sha'));
        foreach ($commitRows as $row) {
            self::assertSame($repositoryId, $row['repository_id']);
            self::assertSame($runId, $row['ingestion_run_id']);
            self::assertSame('Fixture Author', $row['author_name']);
            self::assertSame('fixture@example.com', $row['author_email']);
            self::assertNotSame('', $row['authored_at_raw']);
            self::assertNotNull($row['authored_at_utc']);
            self::assertNotNull($row['committed_at_utc']);
            self::assertIsString($row['captured_at']);
        }

        $firstRow = $this->connection->fetchAssociative('SELECT * FROM commit_evidence WHERE commit_sha = :sha', ['sha' => $firstSha]);
        self::assertNotFalse($firstRow);
        self::assertSame([], json_decode((string) $firstRow['parent_shas'], true, flags: JSON_THROW_ON_ERROR));

        $secondRow = $this->connection->fetchAssociative('SELECT * FROM commit_evidence WHERE commit_sha = :sha', ['sha' => $secondSha]);
        self::assertNotFalse($secondRow);
        self::assertSame([$firstSha], json_decode((string) $secondRow['parent_shas'], true, flags: JSON_THROW_ON_ERROR));

        $fileRow = $this->connection->fetchAssociative('SELECT * FROM file_change_evidence WHERE commit_sha = :sha', ['sha' => $secondSha]);
        self::assertNotFalse($fileRow);
        self::assertSame('src/App.php', $fileRow['new_path']);
        self::assertSame('A', $fileRow['change_type']);
        self::assertSame(1, (int) $fileRow['additions']);
        self::assertFalse((bool) $fileRow['is_binary']);

        $watermark = $this->connection->fetchAssociative('SELECT * FROM ingestion_watermark');
        self::assertNotFalse($watermark);
        self::assertSame($secondSha, $watermark['last_ingested_commit_sha']);
        self::assertSame($runId, $watermark['last_successful_run_id']);
        self::assertSame('active', $watermark['status']);

        $rawRef = (string) $result['rawEvidenceRef'];
        self::assertNotSame('', $rawRef);
        self::assertStringStartsWith($runId . '/', $rawRef);
        self::assertFileExists(dirname(__DIR__, 3) . '/var/ingestion-runs/' . $rawRef);
    }

    public function testRenameAndBinaryEvidenceArePreserved(): void
    {
        $repository = $this->fixtures->create('rename-binary');
        $this->fixtures->commitFile($repository, 'src/Original.php', str_repeat("<?php // line\n", 20), 'add original');
        $this->fixtures->renameFile($repository, 'src/Original.php', 'src/Renamed.php');
        $this->fixtures->commitFile($repository, 'assets/blob.bin', "\x00\x01\x02\x03binary", 'add binary asset');
        $repositoryId = $this->registerRepository($repository);

        $tester = $this->commandTester('app:ingestion:run');
        self::assertSame(Command::SUCCESS, $tester->execute(['--repository' => $repositoryId]));

        $renameRow = $this->connection->fetchAssociative(
            "SELECT * FROM file_change_evidence WHERE change_type = 'R'"
        );
        self::assertNotFalse($renameRow);
        self::assertSame('src/Original.php', $renameRow['old_path']);
        self::assertSame('src/Renamed.php', $renameRow['new_path']);
        self::assertNotNull($renameRow['rename_score']);

        $binaryRow = $this->connection->fetchAssociative(
            'SELECT * FROM file_change_evidence WHERE new_path = :path',
            ['path' => 'assets/blob.bin']
        );
        self::assertNotFalse($binaryRow);
        self::assertTrue((bool) $binaryRow['is_binary']);
        self::assertNull($binaryRow['additions']);
        self::assertNull($binaryRow['deletions']);
    }

    public function testMergeCommitParentsArePreserved(): void
    {
        $repository = $this->fixtures->create('merge');
        $this->fixtures->commitFile($repository, 'README.md', "base\n", 'base commit');
        $mergeSha = $this->fixtures->mergeBranch($repository, 'feature');
        $repositoryId = $this->registerRepository($repository);

        $tester = $this->commandTester('app:ingestion:run');
        self::assertSame(Command::SUCCESS, $tester->execute(['--repository' => $repositoryId]));

        $mergeRow = $this->connection->fetchAssociative('SELECT * FROM commit_evidence WHERE commit_sha = :sha', ['sha' => $mergeSha]);
        self::assertNotFalse($mergeRow);
        $parents = json_decode((string) $mergeRow['parent_shas'], true, flags: JSON_THROW_ON_ERROR);
        self::assertCount(2, $parents);
    }

    private function registerRepository(string $source, ?string $name = null): string
    {
        $tester = $this->commandTester('app:repository:register');
        $arguments = ['--source' => $source];
        if ($name !== null) {
            $arguments['--name'] = $name;
        }
        self::assertSame(Command::SUCCESS, $tester->execute($arguments));

        return (string) $this->json($tester->getDisplay())['repositoryId'];
    }

    /**
     * @return array<string, mixed>
     */
    private function json(string $output): array
    {
        /** @var array<string, mixed> $decoded */
        $decoded = json_decode($output, true, flags: JSON_THROW_ON_ERROR);

        return $decoded;
    }
}
