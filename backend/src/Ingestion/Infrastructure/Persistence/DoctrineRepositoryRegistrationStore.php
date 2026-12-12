<?php

declare(strict_types=1);

namespace App\Ingestion\Infrastructure\Persistence;

use Doctrine\DBAL\Connection;
use Symfony\Component\Uid\Ulid;

final class DoctrineRepositoryRegistrationStore
{
    public function __construct(private readonly Connection $connection)
    {
    }

    /** @return array<string, mixed>|null */
    public function findByCanonicalIdentity(string $canonicalIdentity): ?array
    {
        $row = $this->connection->fetchAssociative('SELECT * FROM repository_registration WHERE canonical_identity = :id', ['id' => $canonicalIdentity]);
        return $row ?: null;
    }

    /** @return array<string, mixed>|null */
    public function findById(string $id): ?array
    {
        $row = $this->connection->fetchAssociative('SELECT * FROM repository_registration WHERE id = :id', ['id' => $id]);
        return $row ?: null;
    }

    /**
     * @param array{source_kind:\App\Ingestion\Domain\Value\SourceKind,canonical_identity:string,primary_source_reference:string,display_name:string} $normalized
     * @return array<string, mixed>
     */
    public function create(array $normalized, ?string $requestedName, \DateTimeImmutable $now): array
    {
        $existing = $this->findByCanonicalIdentity($normalized['canonical_identity']);
        if ($existing !== null) {
            return $existing;
        }

        $id = (new Ulid())->toBase32();
        $name = $requestedName !== null && trim($requestedName) !== '' ? trim($requestedName) : $normalized['display_name'];
        $this->connection->insert('repository_registration', [
            'id' => $id,
            'canonical_identity' => $normalized['canonical_identity'],
            'source_kind' => $normalized['source_kind']->value,
            'display_name' => $name,
            'primary_source_reference' => $normalized['primary_source_reference'],
            'default_scope_ref' => 'default_branch_head',
            'status' => 'active',
            'created_at' => $now->format(DATE_ATOM),
            'updated_at' => $now->format(DATE_ATOM),
        ]);

        return $this->findById($id) ?? throw new \RuntimeException('Repository creation failed.');
    }

    /**
     * @return array<string, mixed>
     */
    public function linkAlias(string $repositoryId, string $aliasType, string $aliasValue, string $normalizedAliasIdentity, \DateTimeImmutable $now): array
    {
        $existing = $this->connection->fetchAssociative('SELECT * FROM repository_alias WHERE normalized_alias_identity = :id', ['id' => $normalizedAliasIdentity]);
        if ($existing !== false) {
            if (($existing['repository_id'] ?? null) !== $repositoryId) {
                throw new \DomainException('Alias already linked to a different repository.');
            }
            return $existing;
        }

        $id = (new Ulid())->toBase32();
        $this->connection->insert('repository_alias', [
            'id' => $id,
            'repository_id' => $repositoryId,
            'alias_type' => $aliasType,
            'alias_value' => $aliasValue,
            'normalized_alias_identity' => $normalizedAliasIdentity,
            'created_at' => $now->format(DATE_ATOM),
        ]);
        $row = $this->connection->fetchAssociative('SELECT * FROM repository_alias WHERE id = :id', ['id' => $id]);
        return $row ?: throw new \RuntimeException('Alias creation failed.');
    }

    /** @return array<string, mixed> */
    public function getStatus(string $repositoryId): array
    {
        $repo = $this->findById($repositoryId);
        if ($repo === null) {
            throw new \InvalidArgumentException('Repository not found: ' . $repositoryId);
        }

        $run = $this->connection->fetchAssociative(
            'SELECT * FROM ingestion_run WHERE repository_id = :id ORDER BY created_at DESC LIMIT 1',
            ['id' => $repositoryId]
        );
        $watermark = $this->connection->fetchAssociative(
            'SELECT * FROM ingestion_watermark WHERE repository_id = :id AND scope_ref = :scope ORDER BY updated_at DESC LIMIT 1',
            ['id' => $repositoryId, 'scope' => $repo['default_scope_ref']]
        );

        return [
            'repository' => $repo,
            'last_run' => $run ?: null,
            'watermark' => $watermark ?: null,
        ];
    }

    public function markConflict(string $repositoryId, \DateTimeImmutable $now): void
    {
        $this->connection->update('repository_registration', [
            'status' => 'conflict',
            'updated_at' => $now->format(DATE_ATOM),
        ], ['id' => $repositoryId]);
    }

    public function markActive(string $repositoryId, \DateTimeImmutable $now): void
    {
        $this->connection->update('repository_registration', [
            'status' => 'active',
            'updated_at' => $now->format(DATE_ATOM),
        ], ['id' => $repositoryId]);
    }
}
