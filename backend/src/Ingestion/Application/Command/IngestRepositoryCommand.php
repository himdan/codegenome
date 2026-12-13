<?php

declare(strict_types=1);

namespace App\Ingestion\Application\Command;

final readonly class IngestRepositoryCommand
{
    public function __construct(
        public string $repositoryReference,
        public ?string $actor = null,
        public ?int $maxCommits = null,
        public ?int $maxRuntimeSeconds = null,
    ) {
    }
}
