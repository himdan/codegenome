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
}
