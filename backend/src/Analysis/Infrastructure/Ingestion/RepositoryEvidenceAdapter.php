<?php

declare(strict_types=1);

namespace App\Analysis\Infrastructure\Ingestion;

use App\Analysis\Domain\Port\RepositoryEvidencePort;
use App\Ingestion\Domain\Port\GitHistoryPort;
use App\Ingestion\Domain\Port\GitSnapshotPort;
use App\Ingestion\Infrastructure\Persistence\DoctrineIngestionRunStore;
use App\Ingestion\Infrastructure\Persistence\DoctrineRepositoryRegistrationStore;

final class RepositoryEvidenceAdapter implements RepositoryEvidencePort
{
    public function __construct(
        private readonly DoctrineRepositoryRegistrationStore $registrations,
        private readonly DoctrineIngestionRunStore $runs,
        private readonly GitHistoryPort $gitHistory,
        private readonly GitSnapshotPort $gitSnapshot,
    ) {
    }

    public function listActiveRepositories(): array
    {
        return array_map(
            static fn (array $row): array => [
                'id' => (string) $row['id'],
                'scope_ref' => (string) ($row['default_scope_ref'] ?? 'default_branch_head'),
            ],
            $this->registrations->listActive(),
        );
    }

    public function findRepository(string $reference): ?array
    {
        $row = $this->registrations->findById($reference)
            ?? $this->registrations->findByCanonicalIdentity($reference);
        if ($row === null) {
            return null;
        }

        return [
            'id' => (string) $row['id'],
            'source_reference' => (string) ($row['primary_source_reference'] ?? ''),
            'canonical_identity' => (string) ($row['canonical_identity'] ?? ''),
            'default_branch' => isset($row['default_branch']) ? (string) $row['default_branch'] : null,
        ];
    }

    public function findIngestionWatermark(string $repositoryId, string $scopeRef): ?array
    {
        $row = $this->runs->findWatermark($repositoryId, $scopeRef);
        if ($row === null) {
            return null;
        }

        return [
            'repository_id' => (string) $row['repository_id'],
            'scope_ref' => (string) $row['scope_ref'],
            'last_ingested_commit_sha' => (string) $row['last_ingested_commit_sha'],
        ];
    }

    public function listCommitRange(string $sourceReference, string $headSha, ?string $afterSha): array
    {
        return $this->gitHistory->listCommitShas($sourceReference, $headSha, $afterSha);
    }

    public function isAncestor(string $sourceReference, string $ancestorSha, string $descendantSha): bool
    {
        return $this->gitHistory->isAncestor($sourceReference, $ancestorSha, $descendantSha);
    }

    public function listTree(string $sourceReference, string $commitSha): array
    {
        return $this->gitSnapshot->listTree($sourceReference, $commitSha);
    }

    public function readBlob(string $sourceReference, string $blobSha): string
    {
        return $this->gitSnapshot->readBlob($sourceReference, $blobSha);
    }

    public function getCommitContext(string $repositoryId, string $commitSha): array
    {
        $repo = $this->registrations->findById($repositoryId);
        if ($repo === null) {
            return ['parent_sha' => null, 'file_changes' => []];
        }
        $sourceReference = (string) ($repo['primary_source_reference'] ?? $repo['source_reference'] ?? '');
        $data = $this->gitHistory->readCommit($sourceReference, $commitSha);
        $parentShas = $data['commit']->parentShas;
        $changes = [];
        foreach ($data['files'] as $file) {
            $changes[] = [
                'path' => (string) ($file->newPath ?? $file->oldPath ?? ''),
                'old_path' => $file->oldPath,
                'change_type' => (string) $file->changeType,
            ];
        }

        return ['parent_sha' => $parentShas[0] ?? null, 'file_changes' => $changes];
    }
}
