<?php

declare(strict_types=1);

namespace App\Lineage\Infrastructure\Persistence;

use App\Lineage\Domain\Port\LineageStorePort;
use Doctrine\DBAL\Connection;

final class DoctrineLineageStore implements LineageStorePort
{
    public function __construct(private readonly Connection $connection)
    {
    }

    /** @return array<string,mixed>|null */
    public function findProfileById(string $profileId): ?array
    {
        $row = $this->connection->fetchAssociative('SELECT * FROM analysis_profile WHERE id = ?', [$profileId]);

        return $row === false ? null : $row;
    }

    /** @return array<string,mixed>|null */
    public function findAnalysisWatermark(string $repositoryId, string $scopeRef): ?array
    {
        $row = $this->connection->fetchAssociative(
            'SELECT * FROM analysis_watermark WHERE repository_id = ? AND scope_ref = ?',
            [$repositoryId, $scopeRef],
        );

        return $row === false ? null : $row;
    }

    /** @return array<string,mixed>|null */
    public function findLineageWatermark(string $repositoryId, string $profileId): ?array
    {
        $row = $this->connection->fetchAssociative(
            'SELECT * FROM lineage_watermark WHERE repository_id = ? AND profile_id = ?',
            [$repositoryId, $profileId],
        );

        return $row === false ? null : $row;
    }

    /** @return array<string,mixed>|null */
    public function findRunById(string $runId): ?array
    {
        $row = $this->connection->fetchAssociative('SELECT * FROM lineage_run WHERE id = ?', [$runId]);

        return $row === false ? null : $row;
    }

    /** @param array<string,mixed> $data */
    public function createRun(array $data, \DateTimeImmutable $now): void
    {
        $this->connection->executeStatement(
            'INSERT INTO lineage_run (id, repository_id, profile_id, rule_version, status, from_commit_sha, to_commit_sha, started_at)
             VALUES (:id, :repository_id, :profile_id, :rule_version, :status, :from_commit_sha, :to_commit_sha, :started_at)',
            [
                'id' => (string) $data['id'],
                'repository_id' => (string) $data['repository_id'],
                'profile_id' => (string) $data['profile_id'],
                'rule_version' => (string) $data['rule_version'],
                'status' => (string) $data['status'],
                'from_commit_sha' => $data['from_commit_sha'] ?? null,
                'to_commit_sha' => $data['to_commit_sha'] ?? null,
                'started_at' => $now->format('Y-m-d H:i:sP'),
            ],
        );
    }

    /** @param array<string,mixed> $data */
    public function finishRun(string $runId, string $status, array $data, \DateTimeImmutable $now): void
    {
        $this->connection->executeStatement(
            'UPDATE lineage_run SET status = :status, finished_at = :finished_at,
                from_commit_sha = COALESCE(:from_commit_sha, from_commit_sha),
                to_commit_sha = COALESCE(:to_commit_sha, to_commit_sha),
                commits_scanned = :commits_scanned, entities_seen = :entities_seen,
                events_created = :events_created, ambiguous_events = :ambiguous_events,
                unlinked_events = :unlinked_events, error_category = :error_category, safe_error_message = :safe_error_message
             WHERE id = :id',
            [
                'id' => $runId,
                'status' => $status,
                'finished_at' => $now->format('Y-m-d H:i:sP'),
                'from_commit_sha' => $data['from_commit_sha'] ?? null,
                'to_commit_sha' => $data['to_commit_sha'] ?? null,
                'commits_scanned' => (int) ($data['commits_scanned'] ?? 0),
                'entities_seen' => (int) ($data['entities_seen'] ?? 0),
                'events_created' => (int) ($data['events_created'] ?? 0),
                'ambiguous_events' => (int) ($data['ambiguous_events'] ?? 0),
                'unlinked_events' => (int) ($data['unlinked_events'] ?? 0),
                'error_category' => $data['error_category'] ?? null,
                'safe_error_message' => $data['safe_error_message'] ?? null,
            ],
        );
    }

    /** @return list<array<string,mixed>> */
    public function listActiveEntities(string $repositoryId, string $profileId, string $commitSha): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT * FROM lineage_entity WHERE repository_id = ? AND profile_id = ? AND last_seen_commit_sha = ?',
            [$repositoryId, $profileId, $commitSha],
        );

        /** @var list<array<string,mixed>> $rows */
        return $rows;
    }

    /** @param array<string,mixed> $entity */
    public function insertEntity(array $entity): void
    {
        $this->connection->executeStatement(
            'INSERT INTO lineage_entity (id, repository_id, profile_id, kind, first_seen_commit_sha, last_seen_commit_sha, path, qualified_name, entity_fingerprint, created_at, updated_at)
             VALUES (:id, :repository_id, :profile_id, :kind, :first_seen_commit_sha, :last_seen_commit_sha, :path, :qualified_name, :entity_fingerprint, :created_at, :updated_at)',
            $entity,
        );
    }

    public function advanceEntity(string $entityId, string $commitSha, string $path, string $qualifiedName, string $entityFingerprint, \DateTimeImmutable $now): void
    {
        $this->connection->executeStatement(
            'UPDATE lineage_entity SET last_seen_commit_sha = :commit_sha, path = :path, qualified_name = :qualified_name, entity_fingerprint = :entity_fingerprint, updated_at = :updated_at WHERE id = :id',
            [
                'id' => $entityId,
                'commit_sha' => $commitSha,
                'path' => $path,
                'qualified_name' => $qualifiedName,
                'entity_fingerprint' => $entityFingerprint,
                'updated_at' => $now->format('Y-m-d H:i:sP'),
            ],
        );
    }

    /** @param array<string,mixed> $event */
    public function insertEvent(array $event): void
    {
        $this->connection->executeStatement(
            'INSERT INTO lineage_event (id, lineage_run_id, repository_id, profile_id, commit_sha, parent_commit_sha, event_type, evidence_type, confidence, rule_version,
                source_entity_id, target_entity_id, source_path, target_path, source_qualified_name, target_qualified_name, source_fingerprint, target_fingerprint, candidates, created_at)
             VALUES (:id, :lineage_run_id, :repository_id, :profile_id, :commit_sha, :parent_commit_sha, :event_type, :evidence_type, :confidence, :rule_version,
                :source_entity_id, :target_entity_id, :source_path, :target_path, :source_qualified_name, :target_qualified_name, :source_fingerprint, :target_fingerprint, :candidates, :created_at)',
            $event,
        );
    }

    public function upsertWatermark(string $repositoryId, string $profileId, string $commitSha, string $runId, \DateTimeImmutable $now): void
    {
        $this->connection->executeStatement(
            'INSERT INTO lineage_watermark (id, repository_id, profile_id, last_commit_sha, last_lineage_run_id, updated_at)
             VALUES (:id, :repository_id, :profile_id, :last_commit_sha, :run_id, :updated_at)
             ON CONFLICT (repository_id, profile_id) DO UPDATE SET
                last_commit_sha = EXCLUDED.last_commit_sha,
                last_lineage_run_id = EXCLUDED.last_lineage_run_id,
                updated_at = EXCLUDED.updated_at',
            [
                'id' => 'lw_' . bin2hex(random_bytes(12)),
                'repository_id' => $repositoryId,
                'profile_id' => $profileId,
                'last_commit_sha' => $commitSha,
                'run_id' => $runId,
                'updated_at' => $now->format('Y-m-d H:i:sP'),
            ],
        );
    }

    /**
     * @template T
     * @param callable():T $callback
     * @return T
     */
    public function transactional(callable $callback): mixed
    {
        /** @var \Closure(\Doctrine\DBAL\Connection):T $wrapped */
        $wrapped = static fn (\Doctrine\DBAL\Connection $connection): mixed => $callback();

        return $this->connection->transactional($wrapped);
    }

    /** @return list<array<string,mixed>> */
    public function listEventsForCommit(string $repositoryId, string $profileId, string $commitSha): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT * FROM lineage_event WHERE repository_id = ? AND profile_id = ? AND commit_sha = ? ORDER BY created_at, id',
            [$repositoryId, $profileId, $commitSha],
        );

        /** @var list<array<string,mixed>> $rows */
        return $rows;
    }

    /** @return list<array<string,mixed>> */
    public function listEventsForEntity(string $repositoryId, string $profileId, string $entityId): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT * FROM lineage_event WHERE repository_id = ? AND profile_id = ? AND (source_entity_id = ? OR target_entity_id = ?) ORDER BY created_at, id',
            [$repositoryId, $profileId, $entityId, $entityId],
        );

        /** @var list<array<string,mixed>> $rows */
        return $rows;
    }
}
