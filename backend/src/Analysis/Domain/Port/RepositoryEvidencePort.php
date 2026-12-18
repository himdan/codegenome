<?php

declare(strict_types=1);

namespace App\Analysis\Domain\Port;

interface RepositoryEvidencePort
{
    /** @return list<array{id:string,scope_ref:string}> */
    public function listActiveRepositories(): array;

    /** @return array<string, mixed>|null */
    public function findRepository(string $reference): ?array;

    /** @return array<string, mixed>|null */
    public function findIngestionWatermark(string $repositoryId, string $scopeRef): ?array;

    /** @return list<string> commit SHAs oldest->newest from afterSha (exclusive) to headSha (inclusive) */
    public function listCommitRange(string $sourceReference, string $headSha, ?string $afterSha): array;

    public function isAncestor(string $sourceReference, string $ancestorSha, string $descendantSha): bool;

    /**
     * @return list<array{path:string, blob_sha:string, kind:string, size:int|null}>
     */
    public function listTree(string $sourceReference, string $commitSha): array;

    public function readBlob(string $sourceReference, string $blobSha): string;

    /**
     * @return array{parent_sha:?string, file_changes:list<array{path:string,old_path:?string,change_type:string}>}
     */
    public function getCommitContext(string $repositoryId, string $commitSha): array;
}
