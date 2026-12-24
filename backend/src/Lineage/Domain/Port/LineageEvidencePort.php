<?php

declare(strict_types=1);

namespace App\Lineage\Domain\Port;

interface LineageEvidencePort
{
    /** @return array<string,mixed>|null */
    public function findRepository(string $reference): ?array;

    /** @return list<array<string,mixed>> commits in ancestor->head order */
    public function listAnalyzedCommits(string $repositoryId, string $profileId): array;

    /**
     * Named function/method/class observations for one analyzed commit.
     * @return list<array<string,mixed>>
     */
    public function listEntityObservations(string $repositoryId, string $profileId, string $commitSha): array;

    /** @return list<string> paths deleted in commitSha */
    public function listDeletedPaths(string $repositoryId, string $commitSha): array;
}
