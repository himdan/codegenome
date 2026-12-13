<?php

declare(strict_types=1);

namespace App\Ingestion\Application\DTO;

final readonly class IngestRepositoryResult
{
    public function __construct(
        public string $runId,
        public string $repositoryId,
        public string $status,
        public string $scope,
        public ?string $resolvedScopeRef,
        public ?string $resolvedHeadSha,
        public int $commitsDiscovered,
        public int $commitsIngested,
        public int $commitsSkipped,
        public int $filesDiscovered,
        public int $filesIngested,
        public ?\DateTimeImmutable $startedAt,
        public ?\DateTimeImmutable $finishedAt,
        public bool $conflictDetected,
        public ?SafeIngestionError $error = null,
        public ?string $rawEvidenceRef = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $result = [
            'runId' => $this->runId,
            'repositoryId' => $this->repositoryId,
            'status' => $this->status,
            'scope' => $this->scope,
            'resolvedScopeRef' => $this->resolvedScopeRef,
            'resolvedHeadSha' => $this->resolvedHeadSha,
            'counts' => [
                'commitsDiscovered' => $this->commitsDiscovered,
                'commitsIngested' => $this->commitsIngested,
                'commitsSkipped' => $this->commitsSkipped,
                'fileChangesDiscovered' => $this->filesDiscovered,
                'fileChangesIngested' => $this->filesIngested,
            ],
            'startedAt' => $this->startedAt?->format(DATE_ATOM),
            'finishedAt' => $this->finishedAt?->format(DATE_ATOM),
            'conflictDetected' => $this->conflictDetected,
            'rawEvidenceRef' => $this->rawEvidenceRef,
        ];

        if ($this->error !== null) {
            $result['error'] = $this->error->toArray();
        }

        return $result;
    }
}
