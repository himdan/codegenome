<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version202612230006AddLineageDeletedCommitSha extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Track lineage entity deletion commit so incremental runs keep active entities';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE lineage_entity ADD COLUMN deleted_commit_sha VARCHAR(64) DEFAULT NULL');
        $this->addSql('CREATE INDEX idx_lineage_entity_active ON lineage_entity (repository_id, profile_id, deleted_commit_sha)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX idx_lineage_entity_active');
        $this->addSql('ALTER TABLE lineage_entity DROP COLUMN deleted_commit_sha');
    }
}
