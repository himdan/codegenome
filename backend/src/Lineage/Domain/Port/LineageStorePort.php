<?php

declare(strict_types=1);

namespace App\Lineage\Domain\Port;

interface LineageStorePort
{
    /** @return array<string,mixed>|null */
    public function findAnalysisWatermark(string $repositoryId, string $scopeRef): ?array;

    /** @return array<string,mixed>|null */
    public function findLineageWatermark(string $repositoryId, string $profileId): ?array;

    /** @param array<string,mixed> $data */
    public function createRun(array $data, \DateTimeImmutable $now): bool;

    /** @param array<string,mixed> $data */
    public function finishRun(string $runId, string $status, array $data, \DateTimeImmutable $now): void;

    /**
     * Non-deleted entities for a repository/profile, in deterministic id order.
     * @return list<array<string,mixed>>
     */
    public function listActiveEntities(string $repositoryId, string $profileId): array;

    /** @param array<string,mixed> $entity */
    public function insertEntity(array $entity): void;

    public function advanceEntity(string $entityId, string $commitSha, string $path, string $qualifiedName, string $entityFingerprint, \DateTimeImmutable $now): void;

    public function markEntityDeleted(string $entityId, string $commitSha): void;

    /** @param array<string,mixed> $event */
    public function insertEvent(array $event): void;

    public function upsertWatermark(string $repositoryId, string $profileId, string $commitSha, string $runId, \DateTimeImmutable $now): void;

    /**
     * @template T
     * @param callable():T $callback
     * @return T
     */
    public function transactional(callable $callback): mixed;

    /** @return list<array<string,mixed>> */
    public function listEventsForCommit(string $repositoryId, string $profileId, string $commitSha): array;

    /** @return list<array<string,mixed>> */
    public function listEventsForEntity(string $repositoryId, string $profileId, string $entityId): array;
}
