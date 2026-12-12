<?php

declare(strict_types=1);

namespace App\Ingestion\Application\Command;

final readonly class RegisterRepositoryCommand
{
    public function __construct(
        public string $sourceReference,
        public ?string $name = null,
        public ?string $aliasOfRepositoryId = null,
    ) {
    }
}
