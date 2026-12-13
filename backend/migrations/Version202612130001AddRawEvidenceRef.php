<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version202612130001AddRawEvidenceRef extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add run-scoped raw Git evidence artifact reference to ingestion_run';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE ingestion_run ADD COLUMN raw_evidence_ref TEXT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE ingestion_run DROP COLUMN raw_evidence_ref');
    }
}
