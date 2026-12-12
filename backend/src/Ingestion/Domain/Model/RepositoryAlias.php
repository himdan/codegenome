<?php

declare(strict_types=1);

namespace App\Ingestion\Domain\Model;

final class RepositoryAlias
{
    public function __construct(
        public string $id,
        public string $repositoryId,
        public string $aliasType,
        public string $aliasValue,
        public string $normalizedAliasIdentity,
        public \DateTimeImmutable $createdAt,
    ) {
    }
}
