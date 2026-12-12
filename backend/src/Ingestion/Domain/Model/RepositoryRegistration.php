<?php

declare(strict_types=1);

namespace App\Ingestion\Domain\Model;

final class RepositoryRegistration
{
    public function __construct(
        public string $id,
        public string $canonicalIdentity,
        public string $sourceKind,
        public string $displayName,
        public string $primarySourceReference,
        public string $defaultScopeRef,
        public string $status,
        public \DateTimeImmutable $createdAt,
        public \DateTimeImmutable $updatedAt,
    ) {
    }
}
