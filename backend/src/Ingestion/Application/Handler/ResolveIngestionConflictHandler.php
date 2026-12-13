<?php

declare(strict_types=1);

namespace App\Ingestion\Application\Handler;

use App\Ingestion\Application\Command\ResolveIngestionConflictCommand;
use App\Ingestion\Application\DTO\ResolveIngestionConflictResult;
use App\Ingestion\Domain\Service\SourceReferenceSanitizer;
use App\Ingestion\Infrastructure\Persistence\DoctrineIngestionRunStore;
use App\Ingestion\Infrastructure\Persistence\DoctrineRepositoryRegistrationStore;

final class ResolveIngestionConflictHandler
{
    private const SCOPE_REF = 'default_branch_head';

    public function __construct(
        private readonly DoctrineRepositoryRegistrationStore $repositories,
        private readonly DoctrineIngestionRunStore $runs,
        private readonly SourceReferenceSanitizer $sanitizer,
    ) {
    }

    public function __invoke(ResolveIngestionConflictCommand $command): ResolveIngestionConflictResult
    {
        if (trim($command->actor) === '') {
            throw new \InvalidArgumentException('Actor is required for conflict resolution.');
        }
        if (trim($command->reason) === '') {
            throw new \InvalidArgumentException('Reason is required for conflict resolution.');
        }

        $repository = $this->repositories->findById($command->repositoryReference)
            ?? $this->repositories->findByCanonicalIdentity($command->repositoryReference);

        if ($repository === null) {
            throw new \InvalidArgumentException('Repository not found: ' . $command->repositoryReference);
        }

        $repositoryId = (string) $repository['id'];
        if ((string) $repository['status'] !== 'conflict') {
            throw new \DomainException('Repository is not in conflict state; no resolution action is required.');
        }

        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $watermark = $this->runs->findWatermark($repositoryId, self::SCOPE_REF);
        $previousSha = $watermark !== null ? (string) $watermark['last_ingested_commit_sha'] : null;
        $runId = $this->runs->findLatestConflictRunId($repositoryId);

        $resolution = $this->repositories->recordConflictResolution(
            $repositoryId,
            $runId,
            trim($command->actor),
            trim($command->reason),
            $command->note !== null ? $this->sanitizer->sanitize($command->note) : null,
            $previousSha,
            $now
        );

        // Explicit resolution is a deliberate re-baseline decision: the stale
        // watermark is removed so the next run scans history afresh. Evidence
        // is never deleted and the previous watermark SHA is retained in the
        // resolution audit row above.
        $this->runs->deleteWatermark($repositoryId, self::SCOPE_REF);
        $this->repositories->markActive($repositoryId, $now);

        return new ResolveIngestionConflictResult(
            repositoryId: $repositoryId,
            status: 'active',
            conflictResolved: true,
            resolvedAt: $now,
            resolvedBy: (string) $resolution['actor'],
            resolutionId: (string) $resolution['id'],
        );
    }
}
