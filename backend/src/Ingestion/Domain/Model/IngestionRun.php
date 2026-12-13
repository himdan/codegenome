<?php

declare(strict_types=1);

namespace App\Ingestion\Domain\Model;

use App\Ingestion\Domain\Value\IngestionRunStatus;

final readonly class IngestionRun
{
    public function __construct(
        public string $id,
        public string $repositoryId,
        public string $requestedScope,
        public ?string $resolvedScopeRef,
        public ?string $resolvedHeadSha,
        public IngestionRunStatus $status,
        public ?\DateTimeImmutable $startedAt,
        public ?\DateTimeImmutable $finishedAt,
        public int $commitsDiscovered,
        public int $commitsIngested,
        public int $commitsSkipped,
        public int $filesDiscovered,
        public int $filesIngested,
        public bool $conflictDetected,
        public ?string $errorCategory,
        public ?string $safeErrorMessage,
        public ?string $gitAdapterVersion,
        public ?string $rawEvidenceRef,
        public \DateTimeImmutable $createdAt,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            id: (string) $row['id'],
            repositoryId: (string) $row['repository_id'],
            requestedScope: (string) $row['requested_scope'],
            resolvedScopeRef: self::nullableString($row['resolved_scope_ref'] ?? null),
            resolvedHeadSha: self::nullableString($row['resolved_head_sha'] ?? null),
            status: IngestionRunStatus::from((string) $row['status']),
            startedAt: self::nullableDate($row['started_at'] ?? null),
            finishedAt: self::nullableDate($row['finished_at'] ?? null),
            commitsDiscovered: (int) ($row['commits_discovered'] ?? 0),
            commitsIngested: (int) ($row['commits_ingested'] ?? 0),
            commitsSkipped: (int) ($row['commits_skipped'] ?? 0),
            filesDiscovered: (int) ($row['files_discovered'] ?? 0),
            filesIngested: (int) ($row['files_ingested'] ?? 0),
            conflictDetected: (bool) ($row['conflict_detected'] ?? false),
            errorCategory: self::nullableString($row['error_category'] ?? null),
            safeErrorMessage: self::nullableString($row['safe_error_message'] ?? null),
            gitAdapterVersion: self::nullableString($row['git_adapter_version'] ?? null),
            rawEvidenceRef: self::nullableString($row['raw_evidence_ref'] ?? null),
            createdAt: self::date((string) $row['created_at']),
        );
    }

    private static function nullableString(mixed $value): ?string
    {
        return $value === null ? null : (string) $value;
    }

    private static function nullableDate(mixed $value): ?\DateTimeImmutable
    {
        return $value === null ? null : self::date((string) $value);
    }

    private static function date(string $value): \DateTimeImmutable
    {
        return new \DateTimeImmutable($value);
    }
}
