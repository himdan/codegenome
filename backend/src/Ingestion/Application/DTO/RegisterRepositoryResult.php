<?php

declare(strict_types=1);

namespace App\Ingestion\Application\DTO;

final readonly class RegisterRepositoryResult
{
    public function __construct(
        public string $repositoryId,
        public string $canonicalIdentity,
        public string $sourceKind,
        public string $name,
        public string $status,
        public bool $created,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'repositoryId' => $this->repositoryId,
            'canonicalIdentity' => $this->canonicalIdentity,
            'sourceKind' => $this->sourceKind,
            'name' => $this->name,
            'status' => $this->status,
            'created' => $this->created,
        ];
    }
}
