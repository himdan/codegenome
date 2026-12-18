<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version202612170004CreateReanalysisJobSchema extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create durable re-analysis job queue (profile-drift triggered, claim/retry/dead-letter)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE analysis_reanalysis_job (
            id VARCHAR(64) NOT NULL,
            repository_id VARCHAR(64) NOT NULL,
            scope_ref VARCHAR(64) NOT NULL,
            profile_id VARCHAR(64) NOT NULL,
            profile_fingerprint CHAR(64) NOT NULL,
            status VARCHAR(32) NOT NULL DEFAULT \'pending\',
            attempts INT NOT NULL DEFAULT 0,
            not_before TIMESTAMP(0) WITH TIME ZONE NOT NULL,
            claimed_at TIMESTAMP(0) WITH TIME ZONE DEFAULT NULL,
            finished_at TIMESTAMP(0) WITH TIME ZONE DEFAULT NULL,
            analysis_run_id VARCHAR(64) DEFAULT NULL,
            error_category VARCHAR(64) DEFAULT NULL,
            safe_error_message TEXT DEFAULT NULL,
            requested_by VARCHAR(255) DEFAULT NULL,
            created_at TIMESTAMP(0) WITH TIME ZONE NOT NULL,
            updated_at TIMESTAMP(0) WITH TIME ZONE NOT NULL,
            PRIMARY KEY(id)
        )');
        $this->addSql('CREATE UNIQUE INDEX uniq_reanalysis_job_active ON analysis_reanalysis_job (repository_id, scope_ref, profile_fingerprint) WHERE status IN (\'pending\', \'running\')');
        $this->addSql('CREATE INDEX idx_reanalysis_job_claim ON analysis_reanalysis_job (status, not_before)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS analysis_reanalysis_job');
    }
}
