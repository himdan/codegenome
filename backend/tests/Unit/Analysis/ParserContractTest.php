<?php

declare(strict_types=1);

namespace App\Tests\Unit\Analysis;

use App\Analysis\Application\DTO\FileParseResult;
use App\Analysis\Application\DTO\ParserInput;
use PHPUnit\Framework\TestCase;

final class ParserContractTest extends TestCase
{
    public function testParserInputEncodesContentAndOptionalParent(): void
    {
        $input = new ParserInput('src/Foo.php', 'blob1', 'php', 'tree-sitter-php', '<?php', '<?php old');
        $payload = $input->toArray();

        self::assertSame('src/Foo.php', $payload['path']);
        self::assertSame('blob1', $payload['blob_sha']);
        self::assertSame(base64_encode('<?php'), $payload['content_b64']);
        self::assertSame(base64_encode('<?php old'), $payload['parent_content_b64']);
        self::assertTrue($payload['options']['record_embedded_unknown']);
    }

    public function testParserInputWithoutParentSendsNull(): void
    {
        $payload = (new ParserInput('src/Foo.php', 'blob1', 'php', 'tree-sitter-php', '<?php'))->toArray();

        self::assertNull($payload['parent_content_b64']);
    }

    public function testParseResultMapsAllEvidenceFields(): void
    {
        $result = FileParseResult::fromArray([
            'path' => 'src/Foo.php',
            'blob_sha' => 'blob1',
            'status' => 'analyzed',
            'loc' => ['total' => 3, 'blank' => 0, 'comment' => 0, 'code' => 3, 'exactness' => 'exact', 'evidence' => 'observed'],
            'entities' => [['ordinal' => 1, 'evidence' => 'observed']],
            'entity_status' => 'extracted',
            'ast_fingerprint' => 'ast',
            'structural_fingerprint' => 'struct',
            'parent_structural_fingerprint' => 'parent-struct',
            'embedded_regions_unknown' => true,
            'grammar' => ['name' => 'tree-sitter-php', 'version' => '0.25.2'],
        ]);

        self::assertSame('analyzed', $result->status);
        self::assertNotNull($result->loc);
        self::assertSame('observed', $result->loc['evidence']);
        self::assertCount(1, $result->entities);
        self::assertSame('parent-struct', $result->parentStructuralFingerprint);
        self::assertTrue($result->embeddedRegionsUnknown);
        self::assertSame('tree-sitter-php', $result->grammarName);
        self::assertSame('0.25.2', $result->grammarVersion);
    }

    public function testParseFailureKeepsFailureEvidence(): void
    {
        $result = FileParseResult::fromArray([
            'path' => 'src/Foo.php',
            'blob_sha' => 'blob1',
            'status' => 'parse_failed',
            'loc' => null,
            'entities' => [],
            'entity_status' => 'unknown',
            'failure' => ['category' => 'internal', 'message' => 'Parser error: ValueError'],
        ]);

        self::assertSame('parse_failed', $result->status);
        self::assertNull($result->loc);
        self::assertSame('unknown', $result->entityStatus);
        self::assertNotNull($result->failure);
        self::assertSame('internal', $result->failure['category']);
    }
}
