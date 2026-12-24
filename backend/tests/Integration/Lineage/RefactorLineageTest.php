<?php

declare(strict_types=1);

namespace App\Tests\Integration\Lineage;

final class RefactorLineageTest extends LineageTestCase
{
    public function testMoveAndRenameAreLinkedNotCreated(): void
    {
        $repo = $this->fixtures->create('lineage-mr');
        $this->fixtures->commitSources($repo, [
            'src/Old.php' => "<?php\nfunction greet(string \$name): string { return 'hi ' . \$name; }\n",
        ], 'c1');
        // rename the symbol and move the file in one commit
        $sha2 = $this->fixtures->moveAndReplace($repo, 'src/Old.php', 'src/New.php', "<?php\nfunction hello(string \$name): string { return 'hi ' . \$name; }\n", 'move+rename');

        $repositoryId = $this->registerAndIngest($repo);
        $this->analyze($repositoryId);
        $run = $this->runLineage($repositoryId);
        self::assertSame('complete', $run['status']);

        $events = $this->lineageStatus($repositoryId, ['--commit' => $sha2])['events'];
        $types = array_column($events, 'event_type');
        self::assertNotContains('created', $types);

        $renamed = $this->findByType($events, 'renamed');
        self::assertNotNull($renamed);
        self::assertSame('greet', $renamed['source_qualified_name']);
        self::assertSame('hello', $renamed['target_qualified_name']);
        self::assertSame('src/Old.php', $renamed['source_path']);
        self::assertSame('src/New.php', $renamed['target_path']);
        self::assertSame('observed', $renamed['evidence_type']);
        self::assertSame($renamed['source_entity_id'], $renamed['target_entity_id']);
    }

    public function testMoveOnlyIsLinked(): void
    {
        $repo = $this->fixtures->create('lineage-move');
        $this->fixtures->commitSources($repo, [
            'src/A.php' => "<?php\nfunction ping(): int { return 1; }\n",
        ], 'c1');
        $sha2 = $this->fixtures->moveAndReplace($repo, 'src/A.php', 'lib/A.php', "<?php\nfunction ping(): int { return 1; }\n", 'move');

        $repositoryId = $this->registerAndIngest($repo);
        $this->analyze($repositoryId);
        $this->runLineage($repositoryId);

        $events = $this->lineageStatus($repositoryId, ['--commit' => $sha2])['events'];
        $moved = $this->findByType($events, 'moved');
        self::assertNotNull($moved);
        self::assertSame('ping', $moved['source_qualified_name']);
        self::assertSame('ping', $moved['target_qualified_name']);
        self::assertSame('src/A.php', $moved['source_path']);
        self::assertSame('lib/A.php', $moved['target_path']);
        self::assertNotContains('created', array_column($events, 'event_type'));
    }

    public function testSplitAndMerge(): void
    {
        $repo = $this->fixtures->create('lineage-split-merge');
        $this->fixtures->commitSources($repo, [
            'src/Util.php' => "<?php\nfunction big(): int { return 1; }\n",
        ], 'c1');
        // split: replace big() with two new functions in same file
        $sha2 = $this->fixtures->commitSources($repo, [
            'src/Util.php' => "<?php\nfunction left(): int { return 10; }\nfunction right(): int { return 20; }\n",
        ], 'c2');

        $repositoryId = $this->registerAndIngest($repo);
        $this->analyze($repositoryId);
        $this->runLineage($repositoryId);

        $events = $this->lineageStatus($repositoryId, ['--commit' => $sha2])['events'];
        $types = array_column($events, 'event_type');
        self::assertContains('split', $types);
        $splits = array_values(array_filter($events, static fn (array $e): bool => $e['event_type'] === 'split'));
        self::assertCount(2, $splits);
        self::assertSame('big', $splits[0]['source_qualified_name']);

        // merge: combine two into one
        $sha3 = $this->fixtures->commitSources($repo, [
            'src/Util.php' => "<?php\nfunction merged(): int { return 30; }\n",
        ], 'c3');
        $this->commandTester('app:ingestion:run')->execute(['--repository' => $repositoryId]);
        $this->analyze($repositoryId);
        $this->runLineage($repositoryId);
        $events3 = $this->lineageStatus($repositoryId, ['--commit' => $sha3])['events'];
        self::assertContains('merged', array_column($events3, 'event_type'));
    }

    public function testExtractionIsLinkedToParent(): void
    {
        $repo = $this->fixtures->create('lineage-extract');
        $this->fixtures->commitSources($repo, [
            'src/Util.php' => "<?php\nfunction big(int \$x): int { if (\$x > 0) { return 1; } return 0; }\n",
        ], 'c1');
        $sha2 = $this->fixtures->commitSources($repo, [
            'src/Util.php' => "<?php\nfunction small(): int { return 1; }\n",
        ], 'c2');

        $repositoryId = $this->registerAndIngest($repo);
        $this->analyze($repositoryId);
        $this->runLineage($repositoryId);

        $events = $this->lineageStatus($repositoryId, ['--commit' => $sha2])['events'];
        $extracted = $this->findByType($events, 'extracted');
        self::assertNotNull($extracted);
        self::assertSame('big', $extracted['source_qualified_name']);
        self::assertSame('small', $extracted['target_qualified_name']);
        self::assertSame('inferred', $extracted['evidence_type']);
        self::assertSame(0.75, $extracted['confidence']);
        self::assertNotContains('deleted', array_column($events, 'event_type'));
    }

    public function testCopyIsRecorded(): void
    {
        $repo = $this->fixtures->create('lineage-copy');
        $this->fixtures->commitSources($repo, [
            'src/A.php' => "<?php\nfunction ping(): int { return 1; }\n",
        ], 'c1');
        $sha2 = $this->fixtures->commitAll($repo, [
            'src/A.php' => "<?php\nfunction ping(): int { return 1; }\n",
            'src/B.php' => "<?php\nfunction ping(): int { return 1; }\n",
        ], 'c2');

        $repositoryId = $this->registerAndIngest($repo);
        $this->analyze($repositoryId);
        $this->runLineage($repositoryId);

        $events = $this->lineageStatus($repositoryId, ['--commit' => $sha2])['events'];
        $types = array_column($events, 'event_type');
        self::assertContains('copied', $types);
        $copy = $this->findByType($events, 'copied');
        self::assertNotNull($copy);
        self::assertSame('src/A.php', $copy['source_path']);
        self::assertSame('src/B.php', $copy['target_path']);
        self::assertSame('observed', $copy['evidence_type']);
    }

    /**
     * @param list<array<string,mixed>> $events
     * @return array<string,mixed>|null
     */
    private function findByType(array $events, string $type): ?array
    {
        foreach ($events as $event) {
            if (($event['event_type'] ?? null) === $type) {
                return $event;
            }
        }

        return null;
    }
}
