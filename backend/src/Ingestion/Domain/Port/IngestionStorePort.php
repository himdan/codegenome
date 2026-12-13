<?php

declare(strict_types=1);

namespace App\Ingestion\Domain\Port;

use App\Ingestion\Application\DTO\CommitEvidenceDTO;
use App\Ingestion\Application\DTO\FileChangeEvidenceDTO;

interface IngestionStorePort
{
    /**
     * @return array<string, mixed>|null
     */
    public function findRepositoryByCanonicalIdentity(string $canonicalIdentity): ?array;

    /**
     * @param array{source_kind:\App\Ingestion\Domain\Value\SourceKind,canonical_identity:string,primary_source_reference:string,display_name:string} $normalized
     * @return array<string, mixed>
     */
    public function createRepository(array $normalized, ?string $requestedName, \DateTimeImmutable $now): array;

    /**
     * @return array<string, mixed>|null
     */
    public function findRepositoryById(string $repositoryId): ?array;

    /**
     * @param array<string, scalar|array<scalar>|null> $configSnapshot
     * @return array<string, mixed>
     */
    public function createIngestionRun(string $repositoryId, string $requestedScope, array $configSnapshot, \DateTimeImmutable $now): array;

    public function markRunRunning(string $runId, string $resolvedScopeRef, ?string $resolvedHeadSha, ?string $gitAdapterVersion, \DateTimeImmutable $now): void;

    public function markRunFailed(string $runId, string $errorCategory, string $safeMessage, bool $conflictDetected, \DateTimeImmutable $now): void;

    public function markRunSucceeded(string $runId, int $commitsDiscovered, int $commitsIngested, int $commitsSkipped, int $filesDiscovered, int $filesIngested, ?string $resolvedHeadSha, \DateTimeImmutable $now): void;

    public function setRawEvidenceRef(string $runId, string $rawEvidenceRef): void;

    /**
     * @param list<CommitEvidenceDTO> $commits
     * @param list<FileChangeEvidenceDTO> $fileChanges
     * @return array{ingested:int, skipped:int, files_ingested:int}
     */
    public function persistEvidence(string $repositoryId, string $runId, array $commits, array $fileChanges): array;

    /**
     * @return array<string, mixed>|null
     */
    public function findWatermark(string $repositoryId, string $scopeRef): ?array;

    public function upsertWatermark(string $repositoryId, string $scopeRef, string $lastIngestedCommitSha, string $runId, \DateTimeImmutable $now, string $status = 'active'): void;

    /**
     * @return array<string, mixed>
     */
    public function getRepositoryStatus(string $repositoryId): array;
}
