<?php

declare(strict_types=1);

namespace App\Analysis\Application\DTO;

use App\Ingestion\Application\DTO\SafeIngestionError;

final readonly class AnalyzeRepositoryResult
{
    /**
     * @param array<string,int> $counts
     * @param array<string,string> $completeness
     * @param array<string,mixed> $versions
     */
    public function __construct(
        public string $runId,
        public string $repositoryId,
        public ?string $profileId,
        public ?string $profileFingerprint,
        public string $status,
        public string $analysisMode,
        public string $requestedScope,
        public ?string $requestedCommitSha,
        public ?string $fromCommitSha,
        public ?string $resolvedHeadSha,
        public array $counts,
        public array $completeness,
        public array $versions,
        public ?\DateTimeImmutable $startedAt,
        public ?\DateTimeImmutable $finishedAt,
        public ?string $parserArtifactRef,
        public ?SafeIngestionError $error = null,
    ) {
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        $result = [
            'runId' => $this->runId,
            'repositoryId' => $this->repositoryId,
            'profileId' => $this->profileId,
            'profileFingerprint' => $this->profileFingerprint,
            'status' => $this->status,
            'analysisMode' => $this->analysisMode,
            'requestedScope' => $this->requestedScope,
            'requestedCommitSha' => $this->requestedCommitSha,
            'fromCommitSha' => $this->fromCommitSha,
            'resolvedHeadSha' => $this->resolvedHeadSha,
            'counts' => $this->counts,
            'completeness' => $this->completeness,
            'versions' => $this->versions,
            'startedAt' => $this->startedAt?->format(DATE_ATOM),
            'finishedAt' => $this->finishedAt?->format(DATE_ATOM),
            'parserArtifactRef' => $this->parserArtifactRef,
            'error' => $this->error?->toArray(),
        ];
        return $result;
    }
}
