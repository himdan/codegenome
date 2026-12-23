<?php

declare(strict_types=1);

namespace App\Lineage\Domain\Port;

interface LineageStorePort
{
    /** @return array<string,mixed>|null */
    public function findProfileById(string $profileId): ?array;

    /** @return array<string,mixed>|null */
    public function findAnalysisWatermark(string $repositoryId, string $scopeRef): ?array;

    /** @return array<string,mixed>|null */
    public function findLineageWatermark(string $repositoryId, string $profileId): ?array;

    /** @return array<string,mixed>|null */
    public function findRunById(string $runId): ?array;

    /** @param array<string,mixed> $data */
    public function createRun(array $data, \DateTimeImmutable $now): void;

    /** @param array<string,mixed> $data */
    public function finishRun(string $runId, string $status, array $data, \DateTimeImmutable $now): void;

    /**
     * Active entities for a repository/profile (last_seen_commit_sha == $commitSha).
     * @return list<array<string,mixed>>
     */
    public function listActiveEntities(string $repositoryId, string $profileId, string $commitSha): array;

    /** @param array<string,mixed> $entity */
    public function insertEntity(array $entity): void;

    public function advanceEntity(string $entityId, string $commitSha, string $path, string $qualifiedName, string $entityFingerprint, \DateTimeImmutable $now): void;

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
