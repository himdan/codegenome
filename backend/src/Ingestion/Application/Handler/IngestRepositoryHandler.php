<?php

declare(strict_types=1);

namespace App\Ingestion\Application\Handler;

use App\Ingestion\Application\Command\IngestRepositoryCommand;
use App\Ingestion\Application\DTO\CommitEvidenceDTO;
use App\Ingestion\Application\DTO\FileChangeEvidenceDTO;
use App\Ingestion\Application\DTO\IngestRepositoryResult;
use App\Ingestion\Application\DTO\SafeIngestionError;
use App\Ingestion\Domain\Exception\GitCommandFailed;
use App\Ingestion\Domain\Exception\RepositoryConflictState;
use App\Ingestion\Domain\Model\IngestionRun;
use App\Ingestion\Domain\Port\GitHistoryPort;
use App\Ingestion\Domain\Service\SourceReferenceSanitizer;
use App\Ingestion\Domain\Service\WatermarkConflictPolicy;
use App\Ingestion\Infrastructure\Persistence\DoctrineIngestionRunStore;
use App\Ingestion\Infrastructure\Persistence\DoctrineRepositoryRegistrationStore;
use App\Ingestion\Infrastructure\Persistence\RawEvidenceArtifactWriter;

final class IngestRepositoryHandler
{
    public function __construct(
        private readonly DoctrineRepositoryRegistrationStore $repositories,
        private readonly DoctrineIngestionRunStore $runs,
        private readonly GitHistoryPort $git,
        private readonly RawEvidenceArtifactWriter $artifacts,
        private readonly SourceReferenceSanitizer $sanitizer,
        private readonly WatermarkConflictPolicy $watermarkPolicy,
        private readonly int $maxCommitsPerRun,
        private readonly int $maxChangedFilesPerCommit,
        private readonly int $maxRuntimeSeconds,
    ) {
    }

    public function __invoke(IngestRepositoryCommand $command): IngestRepositoryResult
    {
        $repository = $this->repositories->findById($command->repositoryReference)
            ?? $this->repositories->findByCanonicalIdentity($command->repositoryReference);

        if ($repository === null) {
            throw new \InvalidArgumentException('Repository not found: ' . $command->repositoryReference);
        }

        $repositoryId = (string) $repository['id'];
        $sourceReference = (string) $repository['primary_source_reference'];
        $scopeRef = 'default_branch_head';

        if ((string) $repository['status'] === 'conflict') {
            throw new RepositoryConflictState(
                'Repository is in conflict state. Record an explicit operator resolution before ingesting again.'
            );
        }

        $maxCommits = $command->maxCommits ?? $this->maxCommitsPerRun;
        $maxRuntimeSeconds = $command->maxRuntimeSeconds ?? $this->maxRuntimeSeconds;
        if ($maxCommits < 1 || $maxRuntimeSeconds < 1) {
            throw new \InvalidArgumentException('Limit overrides must be positive integers.');
        }

        $wallClockStart = microtime(true);
        $now = $this->now();

        $runRow = $this->runs->createIngestionRun($repositoryId, $scopeRef, [
            'scope' => $scopeRef,
            'actor' => $command->actor,
            'max_commits_per_run' => $maxCommits,
            'max_changed_files_per_commit' => $this->maxChangedFilesPerCommit,
            'max_runtime_seconds' => $maxRuntimeSeconds,
        ], $now);
        $runId = (string) $runRow['id'];

        try {
            $this->runs->markRunRunning($runId, $scopeRef, null, null, $now);

            try {
                $probe = $this->git->probeRepository($sourceReference);
            } catch (GitCommandFailed $e) {
                return $this->fail($runId, 'source_unreachable', $e->getMessage(), false);
            }

            $headSha = $probe['head_sha'];
            $resolvedScopeRef = $probe['default_branch'] !== null
                ? 'refs/heads/' . $probe['default_branch']
                : $scopeRef;

            $gitVersion = null;
            try {
                $gitVersion = $this->git->gitVersion();
            } catch (GitCommandFailed) {
                $gitVersion = null;
            }

            $this->runs->recordRunResolution($runId, $resolvedScopeRef, $headSha, $gitVersion);

            $overrun = $this->checkRuntime($runId, $wallClockStart, $maxRuntimeSeconds);
            if ($overrun !== null) {
                return $overrun;
            }

            if ($probe['is_empty'] || $headSha === null) {
                return $this->succeed($runId, $resolvedScopeRef, null, 0, 0, 0, 0, 0);
            }

            $watermark = $this->runs->findWatermark($repositoryId, $scopeRef);
            $afterSha = null;

            if ($watermark !== null) {
                $lastSha = (string) $watermark['last_ingested_commit_sha'];
                $ancestor = true;
                if ($lastSha !== $headSha) {
                    try {
                        $ancestor = $this->git->isAncestor($sourceReference, $lastSha, $headSha);
                    } catch (GitCommandFailed $e) {
                        return $this->fail($runId, 'internal', $e->getMessage(), false);
                    }
                }

                $decision = $this->watermarkPolicy->evaluate($lastSha, $headSha, $ancestor);
                if ($decision['conflict']) {
                    $this->repositories->markConflict($repositoryId, $this->now());
                    $this->runs->markWatermarkConflict($repositoryId, $scopeRef, $this->now());
                    return $this->fail(
                        $runId,
                        'conflict',
                        'Watermark commit is not an ancestor of the current default-branch head. History rewrite detected; incremental ingestion is blocked until an explicit operator resolution is recorded.',
                        true
                    );
                }

                $afterSha = $decision['after_sha'];
            }

            try {
                $commitShas = $this->git->listCommitShas($sourceReference, $headSha, $afterSha);
            } catch (GitCommandFailed $e) {
                return $this->fail($runId, 'internal', $e->getMessage(), false);
            }

            if (count($commitShas) > $maxCommits) {
                return $this->fail(
                    $runId,
                    'limit_exceeded',
                    sprintf('Commit limit exceeded: discovered %d commits but the configured maximum is %d.', count($commitShas), $maxCommits),
                    false
                );
            }

            $overrun = $this->checkRuntime($runId, $wallClockStart, $maxRuntimeSeconds);
            if ($overrun !== null) {
                return $overrun;
            }

            /** @var list<CommitEvidenceDTO> $commits */
            $commits = [];
            /** @var list<FileChangeEvidenceDTO> $fileChanges */
            $fileChanges = [];
            /** @var list<array{commit: CommitEvidenceDTO, raw: array{commit: string, changes: string}}> $rawRecords */
            $rawRecords = [];
            $filesDiscovered = 0;

            foreach ($commitShas as $commitSha) {
                $overrun = $this->checkRuntime($runId, $wallClockStart, $maxRuntimeSeconds);
                if ($overrun !== null) {
                    return $overrun;
                }

                try {
                    $read = $this->git->readCommit($sourceReference, $commitSha);
                } catch (GitCommandFailed $e) {
                    return $this->fail($runId, 'internal', $e->getMessage(), false);
                }

                if (count($read['files']) > $this->maxChangedFilesPerCommit) {
                    return $this->fail(
                        $runId,
                        'limit_exceeded',
                        sprintf(
                            'Changed-files limit exceeded for commit %s: %d files but the configured maximum is %d.',
                            $commitSha,
                            count($read['files']),
                            $this->maxChangedFilesPerCommit
                        ),
                        false
                    );
                }

                $commits[] = $read['commit'];
                $filesDiscovered += count($read['files']);
                foreach ($read['files'] as $fileChange) {
                    $fileChanges[] = $fileChange;
                }
                $rawRecords[] = ['commit' => $read['commit'], 'raw' => $read['raw']];
            }

            $overrun = $this->checkRuntime($runId, $wallClockStart, $maxRuntimeSeconds);
            if ($overrun !== null) {
                return $overrun;
            }

            try {
                $rawEvidenceRef = $this->artifacts->write($runId, $rawRecords);
                $counts = $this->runs->persistEvidence($repositoryId, $runId, $commits, $fileChanges, $headSha);
                $this->runs->setRawEvidenceRef($runId, $rawEvidenceRef);
            } catch (\Throwable $e) {
                return $this->fail($runId, 'internal', 'Evidence persistence failed: ' . $this->sanitizer->sanitize($e->getMessage()), false);
            }

            return $this->succeed(
                $runId,
                $resolvedScopeRef,
                $headSha,
                count($commitShas),
                $counts['ingested'],
                $counts['skipped'],
                $filesDiscovered,
                $counts['files_ingested'],
                $rawEvidenceRef
            );
        } catch (\Throwable $e) {
            return $this->fail($runId, 'internal', $e->getMessage(), false);
        }
    }

    private function checkRuntime(string $runId, float $startedAt, int $maxRuntimeSeconds): ?IngestRepositoryResult
    {
        if (microtime(true) - $startedAt <= $maxRuntimeSeconds) {
            return null;
        }

        return $this->fail(
            $runId,
            'limit_exceeded',
            sprintf('Runtime limit exceeded: the configured maximum is %d seconds.', $maxRuntimeSeconds),
            false
        );
    }

    private function succeed(
        string $runId,
        string $resolvedScopeRef,
        ?string $headSha,
        int $commitsDiscovered,
        int $commitsIngested,
        int $commitsSkipped,
        int $filesDiscovered,
        int $filesIngested,
        ?string $rawEvidenceRef = null,
    ): IngestRepositoryResult {
        $this->runs->markRunSucceeded(
            $runId,
            $commitsDiscovered,
            $commitsIngested,
            $commitsSkipped,
            $filesDiscovered,
            $filesIngested,
            $headSha,
            $this->now()
        );

        return $this->result($runId, $resolvedScopeRef, $rawEvidenceRef);
    }

    private function fail(
        string $runId,
        string $category,
        string $safeMessage,
        bool $conflictDetected,
    ): IngestRepositoryResult {
        $message = $this->sanitizer->sanitize($safeMessage);
        $this->runs->markRunFailed($runId, $category, $message, $conflictDetected, $this->now());

        $result = $this->result($runId, null, null);
        $error = new SafeIngestionError($category, $message, [
            'runId' => $runId,
            'repositoryId' => $result->repositoryId,
        ]);

        return new IngestRepositoryResult(
            runId: $result->runId,
            repositoryId: $result->repositoryId,
            status: $result->status,
            scope: $result->scope,
            resolvedScopeRef: $result->resolvedScopeRef,
            resolvedHeadSha: $result->resolvedHeadSha,
            commitsDiscovered: $result->commitsDiscovered,
            commitsIngested: $result->commitsIngested,
            commitsSkipped: $result->commitsSkipped,
            filesDiscovered: $result->filesDiscovered,
            filesIngested: $result->filesIngested,
            startedAt: $result->startedAt,
            finishedAt: $result->finishedAt,
            conflictDetected: $result->conflictDetected,
            error: $error,
            rawEvidenceRef: null,
        );
    }

    private function result(string $runId, ?string $resolvedScopeRef, ?string $rawEvidenceRef): IngestRepositoryResult
    {
        $row = $this->runs->findRunById($runId) ?? throw new \RuntimeException('Ingestion run disappeared: ' . $runId);
        $run = IngestionRun::fromRow($row);

        return new IngestRepositoryResult(
            runId: $run->id,
            repositoryId: $run->repositoryId,
            status: $run->status->value,
            scope: $run->requestedScope,
            resolvedScopeRef: $resolvedScopeRef ?? $run->resolvedScopeRef,
            resolvedHeadSha: $run->resolvedHeadSha,
            commitsDiscovered: $run->commitsDiscovered,
            commitsIngested: $run->commitsIngested,
            commitsSkipped: $run->commitsSkipped,
            filesDiscovered: $run->filesDiscovered,
            filesIngested: $run->filesIngested,
            startedAt: $run->startedAt,
            finishedAt: $run->finishedAt,
            conflictDetected: $run->conflictDetected,
            error: $run->errorCategory !== null
                ? new SafeIngestionError($run->errorCategory, $run->safeErrorMessage ?? '')
                : null,
            rawEvidenceRef: $rawEvidenceRef ?? $run->rawEvidenceRef,
        );
    }

    private function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }
}
