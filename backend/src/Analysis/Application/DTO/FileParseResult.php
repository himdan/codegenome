<?php

declare(strict_types=1);

namespace App\Analysis\Application\DTO;

final readonly class FileParseResult
{
    /**
     * @param array<string,mixed>|null $loc
     * @param list<array<string,mixed>> $entities
     * @param array<string,mixed>|null $failure
     */
    public function __construct(
        public string $path,
        public string $blobSha,
        public string $status,
        public ?array $loc,
        public array $entities,
        public string $entityStatus,
        public ?string $astFingerprint,
        public ?string $structuralFingerprint,
        public ?string $parentStructuralFingerprint,
        public bool $embeddedRegionsUnknown,
        public ?array $failure = null,
        public ?string $runtimeVersion = null,
        public ?string $grammarName = null,
        public ?string $grammarVersion = null,
    ) {
    }

    /** @param array<string,mixed> $row */
    public static function fromArray(array $row): self
    {
        $grammar = is_array($row['grammar'] ?? null) ? $row['grammar'] : [];
        return new self(
            path: (string) ($row['path'] ?? ''),
            blobSha: (string) ($row['blob_sha'] ?? ''),
            status: (string) ($row['status'] ?? 'not_analyzable'),
            loc: is_array($row['loc'] ?? null) ? $row['loc'] : null,
            entities: is_array($row['entities'] ?? null) ? array_values($row['entities']) : [],
            entityStatus: (string) ($row['entity_status'] ?? 'unknown'),
            astFingerprint: isset($row['ast_fingerprint']) ? (string) $row['ast_fingerprint'] : null,
            structuralFingerprint: isset($row['structural_fingerprint']) ? (string) $row['structural_fingerprint'] : null,
            parentStructuralFingerprint: isset($row['parent_structural_fingerprint']) ? (string) $row['parent_structural_fingerprint'] : null,
            embeddedRegionsUnknown: (bool) ($row['embedded_regions_unknown'] ?? false),
            failure: is_array($row['failure'] ?? null) ? $row['failure'] : null,
            runtimeVersion: isset($row['runtime_version']) ? (string) $row['runtime_version'] : null,
            grammarName: isset($grammar['name']) ? (string) $grammar['name'] : null,
            grammarVersion: isset($grammar['version']) ? (string) $grammar['version'] : null,
        );
    }
}
