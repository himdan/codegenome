<?php

declare(strict_types=1);

namespace App\Tests\Unit\Ingestion;

use App\Ingestion\Infrastructure\Git\GitOutputParser;
use PHPUnit\Framework\TestCase;

final class GitCliAdapterParsingTest extends TestCase
{
    private GitOutputParser $parser;

    protected function setUp(): void
    {
        $this->parser = new GitOutputParser();
    }

    public function testParsesCommitMetadataWithRawTimestampsAndMergeParents(): void
    {
        $output = implode("\x1f", [
            'abc123',
            'parent1 parent2',
            'Alice',
            'alice@example.com',
            '2026-01-02T03:04:05+02:00',
            'Bob',
            'bob@example.com',
            '2026-01-02T01:04:05Z',
            "Merge branch 'topic'\n\nBody line\n",
        ]);

        $parsed = $this->parser->parseCommitShow($output);

        self::assertSame('abc123', $parsed['commit_sha']);
        self::assertSame(['parent1', 'parent2'], $parsed['parent_shas']);
        self::assertSame('2026-01-02T03:04:05+02:00', $parsed['authored_at_raw']);
        self::assertSame('+02:00', $parsed['authored_at_utc']?->format('P'));
        self::assertSame("Merge branch 'topic'\n\nBody line", $parsed['message']);
    }

    public function testParsesRootAndMergeCommitParentLists(): void
    {
        $root = $this->parser->parseCommitShow(implode("\x1f", [
            'rootsha', '', 'A', 'a@example.com', '2026-01-01T00:00:00Z', 'A', 'a@example.com', '2026-01-01T00:00:00Z', 'root',
        ]));

        self::assertSame([], $root['parent_shas']);
    }

    public function testParsesRenameCopyAddDeleteAndModifyRawChanges(): void
    {
        $output = implode("\0", [
            ':100644 100644 aaaa bbbb M',
            'src/changed.php',
            ':000000 100644 0000 cccc A',
            'src/added.php',
            ':100644 000000 dddd 0000 D',
            'src/deleted.php',
            ':100644 100644 eeee ffff R100',
            'src/old.php',
            'src/new.php',
            ':100644 100644 1111 2222 C075',
            'src/source.php',
            'src/copied.php',
            '',
        ]);

        $changes = $this->parser->parseRawChanges($output);

        self::assertCount(5, $changes);
        self::assertSame('M', $changes[0]['change_type']);
        self::assertSame('src/changed.php', $changes[0]['old_path']);
        self::assertSame('src/changed.php', $changes[0]['new_path']);
        self::assertSame('A', $changes[1]['change_type']);
        self::assertNull($changes[1]['old_path']);
        self::assertSame('src/added.php', $changes[1]['new_path']);
        self::assertSame('D', $changes[2]['change_type']);
        self::assertSame('src/deleted.php', $changes[2]['old_path']);
        self::assertNull($changes[2]['new_path']);
        self::assertSame('R', $changes[3]['change_type']);
        self::assertSame('src/old.php', $changes[3]['old_path']);
        self::assertSame('src/new.php', $changes[3]['new_path']);
        self::assertSame(100, $changes[3]['rename_score']);
        self::assertSame('C', $changes[4]['change_type']);
        self::assertSame(75, $changes[4]['copy_score']);
    }

    public function testParsesNumstatForTextBinaryAndRenameChanges(): void
    {
        $output = "10\t2\tsrc/a.php\0"
            . "-\t-\tassets/logo.png\0"
            . "3\t1\t\0src/old.php\0src/new.php\0";

        $entries = $this->parser->parseNumstat($output);

        self::assertCount(3, $entries);
        self::assertSame(10, $entries[0]['additions']);
        self::assertSame(2, $entries[0]['deletions']);
        self::assertFalse($entries[0]['is_binary']);
        self::assertNull($entries[1]['additions']);
        self::assertNull($entries[1]['deletions']);
        self::assertTrue($entries[1]['is_binary']);
        self::assertSame(3, $entries[2]['additions']);
        self::assertSame('src/old.php', $entries[2]['old_path']);
        self::assertSame('src/new.php', $entries[2]['new_path']);
    }

    public function testParsesRevListOutput(): void
    {
        self::assertSame(['a', 'b', 'c'], $this->parser->parseRevList("a\nb\nc\n"));
        self::assertSame([], $this->parser->parseRevList("\n"));
    }
}
