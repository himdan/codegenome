<?php

declare(strict_types=1);

namespace App\Analysis\Domain\Port;

interface AnalysisStorePort
{
    /**
     * @param array<string,mixed> $profile
     * @return array<string,mixed>
     */
    public function upsertProfile(array $profile, \DateTimeImmutable $now): array;

    /**
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    public function createRun(array $data, \DateTimeImmutable $now): array;

    /** @return array<string,mixed>|null */
    public function findRunById(string $runId): ?array;

    /** @param array<string,mixed> $data */
    public function markRunRunning(string $runId, array $data, \DateTimeImmutable $now): void;

    /** @param array<string,mixed> $data */
    public function markRunTerminal(string $runId, string $status, array $data, \DateTimeImmutable $now): void;

    /** @return array<string,mixed>|null */
    public function findWatermark(string $repositoryId, string $scopeRef): ?array;

    public function upsertWatermark(string $repositoryId, string $scopeRef, string $commitSha, string $runId, string $profileId, \DateTimeImmutable $now): void;

    /** @return array<string,mixed>|null */
    public function findFileAnalysis(string $repositoryId, string $path, string $blobSha, string $profileId): ?array;

    /**
     * @param array<string,mixed> $commit
     * @param list<array<string,mixed>> $fileAnalyses
     * @param list<array<string,mixed>> $commitFiles
     * @param list<array<string,mixed>> $entities
     */
    public function persistCommitAnalysis(array $commit, array $fileAnalyses, array $commitFiles, array $entities): void;

    /**
     * Executes callback in a transaction. On exception rolls back.
     * @template T
     * @param callable():T $callback
     * @return T
     */
    public function transactional(callable $callback): mixed;
}
