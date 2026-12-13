<?php

declare(strict_types=1);

namespace App\Ingestion\Application\Command;

final readonly class ResolveIngestionConflictCommand
{
    public function __construct(
        public string $repositoryReference,
        public string $actor,
        public string $reason,
        public ?string $note = null,
    ) {
    }
}
