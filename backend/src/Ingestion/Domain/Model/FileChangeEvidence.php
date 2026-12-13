<?php

declare(strict_types=1);

namespace App\Ingestion\Domain\Model;

final readonly class FileChangeEvidence
{
    public function __construct(
        public string $id,
        public string $repositoryId,
        public string $ingestionRunId,
        public string $commitSha,
        public int $ordinal,
        public string $changeType,
        public ?string $oldPath,
        public ?string $newPath,
        public ?int $additions,
        public ?int $deletions,
        public bool $isBinary,
        public ?int $renameScore,
        public ?int $copyScore,
        public ?string $modeBefore,
        public ?string $modeAfter,
        public \DateTimeImmutable $capturedAt,
    ) {
    }
}
