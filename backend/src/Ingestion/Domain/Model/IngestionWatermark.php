<?php

declare(strict_types=1);

namespace App\Ingestion\Domain\Model;

final readonly class IngestionWatermark
{
    public function __construct(
        public string $id,
        public string $repositoryId,
        public string $scopeRef,
        public string $lastIngestedCommitSha,
        public string $lastSuccessfulRunId,
        public \DateTimeImmutable $updatedAt,
        public string $status,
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
            scopeRef: (string) $row['scope_ref'],
            lastIngestedCommitSha: (string) $row['last_ingested_commit_sha'],
            lastSuccessfulRunId: (string) $row['last_successful_run_id'],
            updatedAt: new \DateTimeImmutable((string) $row['updated_at']),
            status: (string) $row['status'],
        );
    }
}
