<?php

declare(strict_types=1);

namespace App\Tests\Unit\Ingestion;

use App\Ingestion\Domain\Service\RepositoryIdentityNormalizer;
use App\Ingestion\Domain\Value\SourceKind;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RepositoryIdentityNormalizerTest extends TestCase
{
    private RepositoryIdentityNormalizer $normalizer;

    protected function setUp(): void
    {
        $this->normalizer = new RepositoryIdentityNormalizer();
    }

    /**
     * @param array{source_kind: SourceKind, canonical_identity: string, primary_source_reference: string, display_name: string} $expected
     */
    #[DataProvider('validSources')]
    public function testNormalizesValidSources(string $source, ?string $name, array $expected): void
    {
        self::assertSame($expected, $this->normalizer->normalize($source, $name));
    }

    /** @return iterable<string, array{string, ?string, array<string, mixed>}> */
    public static function validSources(): iterable
    {
        yield 'absolute local path with trailing slash' => [
            '/srv/repos/demo.git/',
            null,
            [
                'source_kind' => SourceKind::LOCAL_PATH,
                'canonical_identity' => '/srv/repos/demo.git',
                'primary_source_reference' => '/srv/repos/demo.git',
                'display_name' => 'demo.git',
            ],
        ];

        yield 'local path dot segments are collapsed' => [
            '/srv/repos/../repos/demo',
            null,
            [
                'source_kind' => SourceKind::LOCAL_PATH,
                'canonical_identity' => '/srv/repos/demo',
                'primary_source_reference' => '/srv/repos/demo',
                'display_name' => 'demo',
            ],
        ];

        yield 'local path with file scheme' => [
            'file:///srv/repos/demo',
            'Explicit Name',
            [
                'source_kind' => SourceKind::LOCAL_PATH,
                'canonical_identity' => '/srv/repos/demo',
                'primary_source_reference' => '/srv/repos/demo',
                'display_name' => 'Explicit Name',
            ],
        ];

        yield 'local file url with localhost authority' => [
            'file://localhost/srv/repos/demo',
            null,
            [
                'source_kind' => SourceKind::LOCAL_PATH,
                'canonical_identity' => '/srv/repos/demo',
                'primary_source_reference' => '/srv/repos/demo',
                'display_name' => 'demo',
            ],
        ];

        yield 'https url collapses parent segments' => [
            'https://github.com/org/../other/repo.git/',
            null,
            [
                'source_kind' => SourceKind::HTTPS_REMOTE,
                'canonical_identity' => 'https://github.com/other/repo',
                'primary_source_reference' => 'https://github.com/other/repo',
                'display_name' => 'repo',
            ],
        ];

        yield 'https url strips .git and trailing slash' => [
            'https://GitHub.com/Org/Repo.git/',
            null,
            [
                'source_kind' => SourceKind::HTTPS_REMOTE,
                'canonical_identity' => 'https://github.com/Org/Repo',
                'primary_source_reference' => 'https://github.com/Org/Repo',
                'display_name' => 'Repo',
            ],
        ];

        yield 'https url strips default port' => [
            'https://example.com:443/team/repo',
            null,
            [
                'source_kind' => SourceKind::HTTPS_REMOTE,
                'canonical_identity' => 'https://example.com/team/repo',
                'primary_source_reference' => 'https://example.com/team/repo',
                'display_name' => 'repo',
            ],
        ];

        yield 'https url keeps non-default port' => [
            'https://example.com:8443/team/repo',
            null,
            [
                'source_kind' => SourceKind::HTTPS_REMOTE,
                'canonical_identity' => 'https://example.com:8443/team/repo',
                'primary_source_reference' => 'https://example.com:8443/team/repo',
                'display_name' => 'repo',
            ],
        ];

        yield 'https url with explicit name' => [
            'https://example.com/team/repo.git',
            'Team Repo',
            [
                'source_kind' => SourceKind::HTTPS_REMOTE,
                'canonical_identity' => 'https://example.com/team/repo',
                'primary_source_reference' => 'https://example.com/team/repo',
                'display_name' => 'Team Repo',
            ],
        ];
    }

    #[DataProvider('invalidSources')]
    public function testRejectsInvalidSources(string $source, string $expectedMessagePart): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/' . preg_quote($expectedMessagePart, '/') . '/');

        $this->normalizer->normalize($source);
    }

    /** @return iterable<string, array{string, string}> */
    public static function invalidSources(): iterable
    {
        yield 'empty input' => ['   ', 'must not be empty'];
        yield 'http is not allowed' => ['http://github.com/org/repo', 'Only HTTPS'];
        yield 'ssh url is not allowed' => ['ssh://git@github.com/org/repo.git', 'Only HTTPS'];
        yield 'scp syntax is not supported' => ['git@github.com:org/repo.git', 'SSH/scp'];
        yield 'embedded credentials are rejected' => ['https://user:pass@github.com/org/repo.git', 'Embedded credentials'];
        yield 'url without repository path' => ['https://github.com', 'must include a repository path'];
        yield 'relative local path is rejected' => ['srv/repos/demo', 'must be absolute'];
        yield 'remote file url is rejected' => ['file://example.com/srv/repos/demo', 'without a remote host'];
    }

    public function testDisplayNameFallsBackForRootPath(): void
    {
        $result = $this->normalizer->normalize('/');

        self::assertSame(SourceKind::LOCAL_PATH, $result['source_kind']);
        self::assertSame('/', $result['canonical_identity']);
        self::assertSame('repository', $result['display_name']);
    }
}
