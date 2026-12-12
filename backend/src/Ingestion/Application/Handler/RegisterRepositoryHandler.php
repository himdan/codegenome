<?php

declare(strict_types=1);

namespace App\Ingestion\Application\Handler;

use App\Ingestion\Application\Command\RegisterRepositoryCommand;
use App\Ingestion\Application\DTO\RegisterRepositoryResult;
use App\Ingestion\Domain\Service\RepositoryIdentityNormalizer;
use App\Ingestion\Domain\Value\SourceKind;
use App\Ingestion\Infrastructure\Persistence\DoctrineRepositoryRegistrationStore;

final class RegisterRepositoryHandler
{
    public function __construct(
        private readonly RepositoryIdentityNormalizer $normalizer,
        private readonly DoctrineRepositoryRegistrationStore $repositories,
    ) {
    }

    public function __invoke(RegisterRepositoryCommand $command): RegisterRepositoryResult
    {
        $normalized = $this->normalizer->normalize($command->sourceReference, $command->name);
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $existing = $this->repositories->findByCanonicalIdentity($normalized['canonical_identity']);

        if ($command->aliasOfRepositoryId !== null && $command->aliasOfRepositoryId !== '') {
            $target = $this->repositories->findById($command->aliasOfRepositoryId);
            if ($target === null) {
                throw new \InvalidArgumentException('alias-of repository not found: ' . $command->aliasOfRepositoryId);
            }
            if ($existing !== null && $existing['id'] !== $target['id']) {
                throw new \DomainException('Source reference resolves to a different repository than alias target.');
            }

            $this->repositories->linkAlias(
                (string) $target['id'],
                $normalized['source_kind'] === SourceKind::LOCAL_PATH ? 'local_path' : 'https_url',
                $normalized['primary_source_reference'],
                $normalized['canonical_identity'],
                $now
            );

            $repo = $this->repositories->findById((string) $target['id']) ?? $target;
            return new RegisterRepositoryResult(
                repositoryId: (string) $repo['id'],
                canonicalIdentity: (string) $repo['canonical_identity'],
                sourceKind: (string) $repo['source_kind'],
                name: (string) $repo['display_name'],
                status: (string) $repo['status'],
                created: false,
            );
        }

        $created = $existing === null;
        $repo = $existing ?? $this->repositories->create($normalized, $command->name, $now);

        // If this was a local path and a repo exists with same canonical identity, it's idempotent.
        // Explicit alias linking to a different canonical repo is handled above.
        return new RegisterRepositoryResult(
            repositoryId: (string) $repo['id'],
            canonicalIdentity: (string) $repo['canonical_identity'],
            sourceKind: (string) $repo['source_kind'],
            name: (string) $repo['display_name'],
            status: (string) $repo['status'],
            created: $created,
        );
    }
}
