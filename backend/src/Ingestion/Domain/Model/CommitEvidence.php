<?php

declare(strict_types=1);

namespace App\Ingestion\Domain\Model;

final readonly class CommitEvidence
{
    /**
     * @param list<string> $parentShas
     */
    public function __construct(
        public string $id,
        public string $repositoryId,
        public string $ingestionRunId,
        public string $commitSha,
        public array $parentShas,
        public string $authorName,
        public ?string $authorEmail,
        public string $authoredAtRaw,
        public ?\DateTimeImmutable $authoredAtUtc,
        public string $committerName,
        public ?string $committerEmail,
        public string $committedAtRaw,
        public ?\DateTimeImmutable $committedAtUtc,
        public string $message,
        public \DateTimeImmutable $capturedAt,
    ) {
    }
}
