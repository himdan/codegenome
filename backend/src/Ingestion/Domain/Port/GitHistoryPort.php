<?php

declare(strict_types=1);

namespace App\Ingestion\Domain\Port;

interface GitHistoryPort
{
    /**
     * @return array{default_branch: ?string, head_sha: ?string, is_empty: bool}
     */
    public function probeRepository(string $sourceReference): array;

    /**
     * @return list<string> commit SHAs in oldest->newest order for initial/incremental ingestion
     */
    public function listCommitShas(string $sourceReference, string $headSha, ?string $afterSha = null): array;

    /**
     * @return array{
     *     commit: \App\Ingestion\Application\DTO\CommitEvidenceDTO,
     *     files: list<\App\Ingestion\Application\DTO\FileChangeEvidenceDTO>,
     *     raw: array{commit: string, changes: string}
     * }
     */
    public function readCommit(string $sourceReference, string $commitSha): array;

    public function isAncestor(string $sourceReference, string $ancestorSha, string $descendantSha): bool;

    public function gitVersion(): string;
}
