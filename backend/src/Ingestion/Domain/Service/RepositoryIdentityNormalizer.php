<?php

declare(strict_types=1);

namespace App\Ingestion\Domain\Service;

use App\Ingestion\Domain\Value\SourceKind;

final class RepositoryIdentityNormalizer
{
    /**
     * @return array{source_kind: SourceKind, canonical_identity: string, primary_source_reference: string, display_name: string}
     */
    public function normalize(string $sourceReference, ?string $name = null): array
    {
        $ref = trim($sourceReference);
        if ($ref === '') {
            throw new \InvalidArgumentException('source_reference must not be empty.');
        }

        if ($this->looksLikeScpSyntax($ref)) {
            throw new \InvalidArgumentException('SSH/scp repository sources are not supported in v1. Use an HTTPS URL or a local filesystem path.');
        }

        if (str_starts_with(strtolower($ref), 'file://')) {
            return $this->normalizeLocalPath($ref, $name);
        }

        if ($this->looksLikeUrl($ref)) {
            return $this->normalizeRemoteUrl($ref, $name);
        }

        return $this->normalizeLocalPath($ref, $name);
    }

    /**
     * @return array{source_kind: SourceKind, canonical_identity: string, primary_source_reference: string, display_name: string}
     */
    private function normalizeRemoteUrl(string $ref, ?string $name): array
    {
        $parts = parse_url($ref);
        if ($parts === false || !isset($parts['scheme'], $parts['host'])) {
            throw new \InvalidArgumentException('Invalid remote repository URL.');
        }

        $scheme = strtolower((string) $parts['scheme']);
        if ($scheme !== 'https') {
            throw new \InvalidArgumentException('Only HTTPS remote repository URLs are supported in v1.');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new \InvalidArgumentException('Embedded credentials in repository URLs are not allowed. Use runtime credential configuration.');
        }

        $host = strtolower((string) $parts['host']);
        $port = isset($parts['port']) ? (int) $parts['port'] : null;
        if ($port === 443) {
            $port = null;
        }

        $path = rtrim((string) ($parts['path'] ?? ''), '/');
        if (str_ends_with($path, '.git')) {
            $path = substr($path, 0, -4);
        }
        $path = $this->normalizePath($path);
        if ($path === '' || $path === '/' || $path === '.') {
            throw new \InvalidArgumentException('Remote repository URL must include a repository path.');
        }
        if (!str_starts_with($path, '/')) {
            $path = '/' . $path;
        }

        $authority = $host . ($port !== null ? ':' . $port : '');
        $canonical = 'https://' . $authority . $path;
        $display = $name !== null && trim($name) !== '' ? trim($name) : $this->defaultNameFromPath($path);

        return [
            'source_kind' => SourceKind::HTTPS_REMOTE,
            'canonical_identity' => $canonical,
            'primary_source_reference' => $canonical,
            'display_name' => $display,
        ];
    }

    /**
     * @return array{source_kind: SourceKind, canonical_identity: string, primary_source_reference: string, display_name: string}
     */
    private function normalizeLocalPath(string $ref, ?string $name): array
    {
        if (str_starts_with($ref, 'file://')) {
            $parsed = parse_url($ref);
            $host = strtolower((string) ($parsed['host'] ?? ''));
            if ($host !== '' && $host !== 'localhost') {
                throw new \InvalidArgumentException('Only local file:// URLs without a remote host are supported.');
            }
            $ref = (string) ($parsed['path'] ?? '');
        }

        if (!str_starts_with($ref, '/')) {
            throw new \InvalidArgumentException('Local repository path must be absolute.');
        }

        $normalized = $this->normalizePath($ref);
        if ($normalized === '') {
            throw new \InvalidArgumentException('Local repository path must not be empty.');
        }

        $display = $name !== null && trim($name) !== '' ? trim($name) : basename($normalized);

        return [
            'source_kind' => SourceKind::LOCAL_PATH,
            'canonical_identity' => $normalized,
            'primary_source_reference' => $normalized,
            'display_name' => $display !== '' ? $display : 'repository',
        ];
    }

    private function looksLikeUrl(string $ref): bool
    {
        return (bool) preg_match('#^[a-zA-Z][a-zA-Z0-9+.-]*://#', $ref);
    }

    private function looksLikeScpSyntax(string $ref): bool
    {
        return (bool) preg_match('#^[^/@\s]+@[^/:\s]+:#', $ref);
    }

    private function normalizePath(string $path): string
    {
        $isAbsolute = str_starts_with($path, '/');
        $segments = preg_split('#/+#', str_replace('\\', '/', $path)) ?: [];
        $out = [];
        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }
            if ($segment === '..') {
                if ($out !== [] && end($out) !== '..') {
                    array_pop($out);
                    continue;
                }
                if (!$isAbsolute) {
                    $out[] = $segment;
                }
                continue;
            }
            $out[] = $segment;
        }

        $prefix = $isAbsolute ? '/' : '';
        $normalized = $prefix . implode('/', $out);
        if ($isAbsolute && $normalized === '/') {
            return '/';
        }

        return $normalized !== '' ? $normalized : ($isAbsolute ? '/' : '.');
    }

    private function defaultNameFromPath(string $path): string
    {
        $base = basename($path);
        return $base !== '' ? $base : 'repository';
    }
}
