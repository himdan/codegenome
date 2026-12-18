<?php

declare(strict_types=1);

namespace App\Analysis\Infrastructure\Persistence;

use App\Analysis\Domain\Port\ReanalysisJobPort;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;

final class DoctrineReanalysisJobStore implements ReanalysisJobPort
{
    public function __construct(
        private readonly Connection $connection,
        private readonly int $staleAfterSeconds,
    ) {
    }

    public function enqueue(
        string $repositoryId,
        string $scopeRef,
        string $profileId,
        string $profileFingerprint,
        string $requestedBy,
        \DateTimeImmutable $now,
    ): array {
        $id = 'raj_' . bin2hex(random_bytes(12));
        $timestamp = $now->format('Y-m-d H:i:sP');
        $inserted = $this->connection->executeStatement(
            'INSERT INTO analysis_reanalysis_job (
                id, repository_id, scope_ref, profile_id, profile_fingerprint, status, attempts,
                not_before, requested_by, created_at, updated_at
             ) VALUES (
                :id, :repository_id, :scope_ref, :profile_id, :profile_fingerprint, \'pending\', 0,
                :not_before, :requested_by, :created_at, :updated_at
             )
             ON CONFLICT (repository_id, scope_ref, profile_fingerprint)
             WHERE status IN (\'pending\', \'running\') DO NOTHING',
            [
                'id' => $id,
                'repository_id' => $repositoryId,
                'scope_ref' => $scopeRef,
                'profile_id' => $profileId,
                'profile_fingerprint' => $profileFingerprint,
                'not_before' => $timestamp,
                'requested_by' => $requestedBy,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
        );

        $job = $this->findPending($repositoryId, $scopeRef, $profileFingerprint);

        return ['job' => $job ?? [], 'created' => $inserted === 1];
    }

    public function claim(int $limit, \DateTimeImmutable $now): array
    {
        if ($limit < 1) {
            return [];
        }
        $timestamp = $now->format('Y-m-d H:i:sP');
        // A worker that dies mid-job leaves it "running"; reclaim it after the stale window.
        $staleBefore = $now->modify('-' . $this->staleAfterSeconds . ' seconds')->format('Y-m-d H:i:sP');
        $result = $this->connection->executeQuery(
            'UPDATE analysis_reanalysis_job j
             SET status = \'running\', attempts = j.attempts + 1, claimed_at = :now, updated_at = :now
             WHERE j.id IN (
                 SELECT id FROM analysis_reanalysis_job
                 WHERE (status = \'pending\' AND not_before <= :now)
                    OR (status = \'running\' AND claimed_at <= :stale_before)
                 ORDER BY created_at, id
                 FOR UPDATE SKIP LOCKED
                 LIMIT :limit
             )
             RETURNING *',
            ['now' => $timestamp, 'stale_before' => $staleBefore, 'limit' => $limit],
            ['now' => ParameterType::STRING, 'stale_before' => ParameterType::STRING, 'limit' => ParameterType::INTEGER],
        );

        return $result->fetchAllAssociative();
    }

    public function findPending(string $repositoryId, string $scopeRef, string $profileFingerprint): ?array
    {
        $row = $this->connection->fetchAssociative(
            'SELECT * FROM analysis_reanalysis_job
             WHERE repository_id = ? AND scope_ref = ? AND profile_fingerprint = ?
               AND status IN (\'pending\', \'running\')
             ORDER BY created_at DESC LIMIT 1',
            [$repositoryId, $scopeRef, $profileFingerprint],
        );

        return $row === false ? null : $row;
    }

    public function complete(string $jobId, string $runId, string $status, \DateTimeImmutable $now): void
    {
        $timestamp = $now->format('Y-m-d H:i:sP');
        $this->connection->executeStatement(
            'UPDATE analysis_reanalysis_job
             SET status = :status, analysis_run_id = :run_id, finished_at = :finished_at, updated_at = :updated_at
             WHERE id = :id',
            [
                'id' => $jobId,
                'status' => $status === 'failed' ? 'failed' : 'done',
                'run_id' => $runId,
                'finished_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
        );
    }

    public function fail(
        string $jobId,
        int $attempts,
        string $errorCategory,
        string $errorMessage,
        int $maxAttempts,
        int $backoffSeconds,
        \DateTimeImmutable $now,
    ): void {
        $timestamp = $now->format('Y-m-d H:i:sP');
        $deadLettered = $attempts >= $maxAttempts;
        $delay = $deadLettered ? 0 : $backoffSeconds * (2 ** max(0, $attempts - 1));
        $nextRun = $now->modify('+' . $delay . ' seconds')->format('Y-m-d H:i:sP');
        $this->connection->executeStatement(
            'UPDATE analysis_reanalysis_job
             SET status = :status, not_before = :not_before, error_category = :error_category,
                 safe_error_message = :error_message, finished_at = :finished_at, updated_at = :updated_at
             WHERE id = :id',
            [
                'id' => $jobId,
                'status' => $deadLettered ? 'dead_letter' : 'pending',
                'not_before' => $nextRun,
                'error_category' => $errorCategory,
                'error_message' => $errorMessage,
                'finished_at' => $deadLettered ? $timestamp : null,
                'updated_at' => $timestamp,
            ],
        );
    }
}
