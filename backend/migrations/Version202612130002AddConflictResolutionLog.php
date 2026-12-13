<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version202612130002AddConflictResolutionLog extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Record explicit operator conflict-resolution actions (Feature 1 conflict contract)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE ingestion_conflict_resolution (
            id VARCHAR(26) PRIMARY KEY,
            repository_id VARCHAR(26) NOT NULL REFERENCES repository_registration(id) ON DELETE CASCADE,
            ingestion_run_id VARCHAR(26) NULL REFERENCES ingestion_run(id) ON DELETE SET NULL,
            actor TEXT NOT NULL,
            reason TEXT NOT NULL,
            note TEXT NULL,
            previous_watermark_sha VARCHAR(64) NULL,
            resolved_at TIMESTAMPTZ NOT NULL
        )');
        $this->addSql('CREATE INDEX idx_conflict_resolution_repository_resolved_at ON ingestion_conflict_resolution(repository_id, resolved_at DESC)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS ingestion_conflict_resolution');
    }
}
