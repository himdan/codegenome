<?php

declare(strict_types=1);

namespace App\Ingestion\Infrastructure\Persistence;

use App\Ingestion\Application\DTO\CommitEvidenceDTO;
use App\Ingestion\Application\DTO\FileChangeEvidenceDTO;
use App\Ingestion\Domain\Service\IngestionRunTransitionGuard;
use App\Ingestion\Domain\Value\IngestionRunStatus;
use Doctrine\DBAL\Connection;
use Symfony\Component\Uid\Ulid;

final class DoctrineIngestionRunStore
{
    public function __construct(
        private readonly Connection $connection,
        private readonly IngestionRunTransitionGuard $transitions,
    ) {
    }

    /**
     * @param array<string, scalar|array<scalar>|null> $configSnapshot
     * @return array<string, mixed>
     */
    public function createIngestionRun(string $repositoryId, string $requestedScope, array $configSnapshot, \DateTimeImmutable $now): array
    {
        $id = (new Ulid())->toBase32();
        $this->connection->insert('ingestion_run', [
            'id' => $id,
            'repository_id' => $repositoryId,
            'requested_scope' => $requestedScope,
            'status' => IngestionRunStatus::QUEUED->value,
            'commits_discovered' => 0,
            'commits_ingested' => 0,
            'commits_skipped' => 0,
            'files_discovered' => 0,
            'files_ingested' => 0,
            'conflict_detected' => 0,
            'config_snapshot' => json_encode($configSnapshot, JSON_THROW_ON_ERROR),
            'created_at' => $now->format(DATE_ATOM),
        ]);

        return $this->findRunById($id) ?? throw new \RuntimeException('Ingestion run creation failed.');
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findRunById(string $runId): ?array
    {
        $row = $this->connection->fetchAssociative('SELECT * FROM ingestion_run WHERE id = :id', ['id' => $runId]);
        return $row === false ? null : $row;
    }

    public function markRunRunning(string $runId, string $resolvedScopeRef, ?string $resolvedHeadSha, ?string $gitAdapterVersion, \DateTimeImmutable $now): void
    {
        $this->assertTransition($runId, IngestionRunStatus::RUNNING);
        $data = [
            'status' => IngestionRunStatus::RUNNING->value,
            'resolved_scope_ref' => $resolvedScopeRef,
            'started_at' => $now->format(DATE_ATOM),
        ];
        if ($resolvedHeadSha !== null) {
            $data['resolved_head_sha'] = $resolvedHeadSha;
        }
        if ($gitAdapterVersion !== null) {
            $data['git_adapter_version'] = $gitAdapterVersion;
        }
        $this->connection->update('ingestion_run', $data, ['id' => $runId]);
    }

    public function markRunFailed(string $runId, string $errorCategory, string $safeMessage, bool $conflictDetected, \DateTimeImmutable $now): void
    {
        $this->assertTransition($runId, IngestionRunStatus::FAILED);
        $this->connection->update('ingestion_run', [
            'status' => IngestionRunStatus::FAILED->value,
            'finished_at' => $now->format(DATE_ATOM),
            'error_category' => $errorCategory,
            'safe_error_message' => $safeMessage,
            'conflict_detected' => $conflictDetected ? 1 : 0,
        ], ['id' => $runId]);
    }

    public function markRunSucceeded(string $runId, int $commitsDiscovered, int $commitsIngested, int $commitsSkipped, int $filesDiscovered, int $filesIngested, ?string $resolvedHeadSha, \DateTimeImmutable $now): void
    {
        $this->assertTransition($runId, IngestionRunStatus::SUCCEEDED);
        $data = [
            'status' => IngestionRunStatus::SUCCEEDED->value,
            'finished_at' => $now->format(DATE_ATOM),
            'commits_discovered' => $commitsDiscovered,
            'commits_ingested' => $commitsIngested,
            'commits_skipped' => $commitsSkipped,
            'files_discovered' => $filesDiscovered,
            'files_ingested' => $filesIngested,
        ];
        if ($resolvedHeadSha !== null) {
            $data['resolved_head_sha'] = $resolvedHeadSha;
        }
        $this->connection->update('ingestion_run', $data, ['id' => $runId]);
    }

    public function recordRunResolution(string $runId, string $resolvedScopeRef, ?string $resolvedHeadSha, ?string $gitAdapterVersion): void
    {
        $data = ['resolved_scope_ref' => $resolvedScopeRef];
        if ($resolvedHeadSha !== null) {
            $data['resolved_head_sha'] = $resolvedHeadSha;
        }
        if ($gitAdapterVersion !== null) {
            $data['git_adapter_version'] = $gitAdapterVersion;
        }
        $this->connection->update('ingestion_run', $data, ['id' => $runId]);
    }

    public function setRawEvidenceRef(string $runId, string $rawEvidenceRef): void
    {
        if ($rawEvidenceRef === '') {
            return;
        }

        $this->connection->update('ingestion_run', ['raw_evidence_ref' => $rawEvidenceRef], ['id' => $runId]);
    }

    /**
     * @param list<CommitEvidenceDTO> $commits
     * @param list<FileChangeEvidenceDTO> $fileChanges
     * @return array{ingested:int, skipped:int, files_ingested:int}
     */
    public function persistEvidence(string $repositoryId, string $runId, array $commits, array $fileChanges, string $headSha): array
    {
        $filesByCommit = [];
        foreach ($fileChanges as $fileChange) {
            $filesByCommit[$fileChange->commitSha][] = $fileChange;
        }

        $ingested = 0;
        $skipped = 0;
        $filesIngested = 0;
        $capturedAt = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(DATE_ATOM);

        $this->connection->beginTransaction();
        try {
            foreach ($commits as $commit) {
                $affected = $this->connection->executeStatement(
                    'INSERT INTO commit_evidence (
                        id, repository_id, ingestion_run_id, commit_sha, parent_shas,
                        author_name, author_email, authored_at_raw, authored_at_utc,
                        committer_name, committer_email, committed_at_raw, committed_at_utc,
                        message, captured_at
                    ) VALUES (
                        :id, :repository_id, :run_id, :commit_sha, :parent_shas,
                        :author_name, :author_email, :authored_at_raw, :authored_at_utc,
                        :committer_name, :committer_email, :committed_at_raw, :committed_at_utc,
                        :message, :captured_at
                    ) ON CONFLICT (repository_id, commit_sha) DO NOTHING',
                    [
                        'id' => (new Ulid())->toBase32(),
                        'repository_id' => $repositoryId,
                        'run_id' => $runId,
                        'commit_sha' => $commit->commitSha,
                        'parent_shas' => json_encode($commit->parentShas, JSON_THROW_ON_ERROR),
                        'author_name' => $commit->authorName,
                        'author_email' => $commit->authorEmail,
                        'authored_at_raw' => $commit->authoredAtRaw,
                        'authored_at_utc' => $commit->authoredAtUtc?->format(DATE_ATOM),
                        'committer_name' => $commit->committerName,
                        'committer_email' => $commit->committerEmail,
                        'committed_at_raw' => $commit->committedAtRaw,
                        'committed_at_utc' => $commit->committedAtUtc?->format(DATE_ATOM),
                        'message' => $commit->message,
                        'captured_at' => $capturedAt,
                    ]
                );

                if ($affected === 0) {
                    $skipped++;
                    continue;
                }

                $ingested++;
                foreach ($filesByCommit[$commit->commitSha] ?? [] as $fileChange) {
                    $filesIngested += (int) $this->connection->executeStatement(
                        'INSERT INTO file_change_evidence (
                            id, repository_id, ingestion_run_id, commit_sha, ordinal,
                            change_type, old_path, new_path, additions, deletions,
                            is_binary, rename_score, copy_score, mode_before, mode_after,
                            captured_at
                        ) VALUES (
                            :id, :repository_id, :run_id, :commit_sha, :ordinal,
                            :change_type, :old_path, :new_path, :additions, :deletions,
                            :is_binary, :rename_score, :copy_score, :mode_before, :mode_after,
                            :captured_at
                        ) ON CONFLICT (repository_id, commit_sha, ordinal) DO NOTHING',
                        [
                            'id' => (new Ulid())->toBase32(),
                            'repository_id' => $repositoryId,
                            'run_id' => $runId,
                            'commit_sha' => $fileChange->commitSha,
                            'ordinal' => $fileChange->ordinal,
                            'change_type' => $fileChange->changeType,
                            'old_path' => $fileChange->oldPath,
                            'new_path' => $fileChange->newPath,
                            'additions' => $fileChange->additions,
                            'deletions' => $fileChange->deletions,
                            'is_binary' => $fileChange->isBinary ? 1 : 0,
                            'rename_score' => $fileChange->renameScore,
                            'copy_score' => $fileChange->copyScore,
                            'mode_before' => $fileChange->modeBefore,
                            'mode_after' => $fileChange->modeAfter,
                            'captured_at' => $capturedAt,
                        ]
                    );
                }
            }

            $this->upsertWatermark($repositoryId, 'default_branch_head', $headSha, $runId, new \DateTimeImmutable('now', new \DateTimeZone('UTC')));

            $this->connection->commit();
        } catch (\Throwable $e) {
            $this->connection->rollBack();
            throw $e;
        }

        return ['ingested' => $ingested, 'skipped' => $skipped, 'files_ingested' => $filesIngested];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findWatermark(string $repositoryId, string $scopeRef): ?array
    {
        $row = $this->connection->fetchAssociative(
            'SELECT * FROM ingestion_watermark WHERE repository_id = :id AND scope_ref = :scope',
            ['id' => $repositoryId, 'scope' => $scopeRef]
        );

        return $row === false ? null : $row;
    }

    public function upsertWatermark(string $repositoryId, string $scopeRef, string $lastIngestedCommitSha, string $runId, \DateTimeImmutable $now, string $status = 'active'): void
    {
        $this->connection->executeStatement(
            'INSERT INTO ingestion_watermark (
                id, repository_id, scope_ref, last_ingested_commit_sha, last_successful_run_id, updated_at, status
            ) VALUES (
                :id, :repository_id, :scope_ref, :last_sha, :run_id, :updated_at, :status
            ) ON CONFLICT (repository_id, scope_ref) DO UPDATE SET
                last_ingested_commit_sha = EXCLUDED.last_ingested_commit_sha,
                last_successful_run_id = EXCLUDED.last_successful_run_id,
                updated_at = EXCLUDED.updated_at,
                status = EXCLUDED.status',
            [
                'id' => (new Ulid())->toBase32(),
                'repository_id' => $repositoryId,
                'scope_ref' => $scopeRef,
                'last_sha' => $lastIngestedCommitSha,
                'run_id' => $runId,
                'updated_at' => $now->format(DATE_ATOM),
                'status' => $status,
            ]
        );
    }

    public function deleteWatermark(string $repositoryId, string $scopeRef): void
    {
        $this->connection->delete('ingestion_watermark', ['repository_id' => $repositoryId, 'scope_ref' => $scopeRef]);
    }

    public function findLatestConflictRunId(string $repositoryId): ?string
    {
        $runId = $this->connection->fetchOne(
            'SELECT id FROM ingestion_run WHERE repository_id = :id AND conflict_detected = true ORDER BY created_at DESC LIMIT 1',
            ['id' => $repositoryId]
        );

        return $runId === false ? null : (string) $runId;
    }

    public function markWatermarkConflict(string $repositoryId, string $scopeRef, \DateTimeImmutable $now): void
    {
        $this->connection->executeStatement(
            'UPDATE ingestion_watermark SET status = :status, updated_at = :updated_at WHERE repository_id = :id AND scope_ref = :scope',
            [
                'status' => 'conflict',
                'updated_at' => $now->format(DATE_ATOM),
                'id' => $repositoryId,
                'scope' => $scopeRef,
            ]
        );
    }

    private function assertTransition(string $runId, IngestionRunStatus $to): void
    {
        $current = $this->connection->fetchOne('SELECT status FROM ingestion_run WHERE id = :id', ['id' => $runId]);
        if ($current === false) {
            throw new \InvalidArgumentException('Ingestion run not found: ' . $runId);
        }

        $this->transitions->assertCanTransition(IngestionRunStatus::from((string) $current), $to);
    }
}
