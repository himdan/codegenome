<?php

declare(strict_types=1);

namespace App\Ingestion\Application\DTO;

final readonly class ResolveIngestionConflictResult
{
    public function __construct(
        public string $repositoryId,
        public string $status,
        public bool $conflictResolved,
        public \DateTimeImmutable $resolvedAt,
        public string $resolvedBy,
        public ?string $resolutionId = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'repositoryId' => $this->repositoryId,
            'status' => $this->status,
            'conflictResolved' => $this->conflictResolved,
            'resolvedAt' => $this->resolvedAt->format(DATE_ATOM),
            'resolvedBy' => $this->resolvedBy,
            'resolutionId' => $this->resolutionId,
        ];
    }
}
