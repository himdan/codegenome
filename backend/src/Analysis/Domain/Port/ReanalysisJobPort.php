<?php

declare(strict_types=1);

namespace App\Analysis\Domain\Port;

interface ReanalysisJobPort
{
    /**
     * @return array{job:array<string,mixed>,created:bool}
     */
    public function enqueue(
        string $repositoryId,
        string $scopeRef,
        string $profileId,
        string $profileFingerprint,
        string $requestedBy,
        \DateTimeImmutable $now,
    ): array;

    /**
     * @return list<array<string,mixed>>
     */
    public function claim(int $limit, \DateTimeImmutable $now): array;

    /**
     * @return array<string,mixed>|null
     */
    public function findPending(string $repositoryId, string $scopeRef, string $profileFingerprint): ?array;

    public function complete(string $jobId, string $runId, string $status, \DateTimeImmutable $now): void;

    public function fail(
        string $jobId,
        int $attempts,
        string $errorCategory,
        string $errorMessage,
        int $maxAttempts,
        int $backoffSeconds,
        \DateTimeImmutable $now,
    ): void;
}
