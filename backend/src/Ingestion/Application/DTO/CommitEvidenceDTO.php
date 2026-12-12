<?php

declare(strict_types=1);

namespace App\Ingestion\Application\DTO;

final readonly class CommitEvidenceDTO
{
    /**
     * @param list<string> $parentShas
     */
    public function __construct(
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
    ) {
    }
}
