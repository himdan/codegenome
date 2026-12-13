<?php

declare(strict_types=1);

namespace App\Tests\Unit\Ingestion;

use App\Ingestion\Domain\Service\SourceReferenceSanitizer;
use PHPUnit\Framework\TestCase;

final class SourceReferenceSanitizerTest extends TestCase
{
    private SourceReferenceSanitizer $sanitizer;

    protected function setUp(): void
    {
        $this->sanitizer = new SourceReferenceSanitizer();
    }

    public function testRedactsUrlUserInfo(): void
    {
        self::assertSame(
            'https://***@github.com/org/repo.git',
            $this->sanitizer->sanitize('https://user:secret@github.com/org/repo.git')
        );
    }

    public function testRedactsTokenQueryParameters(): void
    {
        self::assertSame(
            'https://github.com/org/repo.git?token=***&ref=main',
            $this->sanitizer->sanitize('https://github.com/org/repo.git?token=abc123&ref=main')
        );
    }

    public function testLeavesPlainValuesUntouched(): void
    {
        self::assertSame('/srv/repos/demo', $this->sanitizer->sanitize('/srv/repos/demo'));
    }

    public function testSanitizesNestedContextKeys(): void
    {
        $result = $this->sanitizer->sanitizeContext([
            'source' => 'https://user:pass@example.com/repo',
            'password' => 'hunter2',
            'nested' => ['access_token' => 'abc', 'path' => '/tmp/x', 'count' => 3],
        ]);

        self::assertSame('https://***@example.com/repo', $result['source']);
        self::assertSame('***', $result['password']);
        self::assertSame('***', $result['nested']['access_token']);
        self::assertSame('/tmp/x', $result['nested']['path']);
        self::assertSame(3, $result['nested']['count']);
    }
}
