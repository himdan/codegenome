<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version202612120001CreateIngestionSchema extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create Feature 1 ingestion schema (repository, run, commit/file evidence, watermark)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE repository_registration (
            id VARCHAR(26) PRIMARY KEY,
            canonical_identity TEXT NOT NULL UNIQUE,
            source_kind VARCHAR(32) NOT NULL,
            display_name VARCHAR(255) NOT NULL,
            primary_source_reference TEXT NOT NULL,
            default_scope_ref VARCHAR(255) NOT NULL DEFAULT \'default_branch_head\',
            status VARCHAR(32) NOT NULL DEFAULT \'active\',
            created_at TIMESTAMPTZ NOT NULL,
            updated_at TIMESTAMPTZ NOT NULL
        )');

        $this->addSql('CREATE TABLE repository_alias (
            id VARCHAR(26) PRIMARY KEY,
            repository_id VARCHAR(26) NOT NULL REFERENCES repository_registration(id) ON DELETE CASCADE,
            alias_type VARCHAR(32) NOT NULL,
            alias_value TEXT NOT NULL,
            normalized_alias_identity TEXT NOT NULL UNIQUE,
            created_at TIMESTAMPTZ NOT NULL
        )');

        $this->addSql('CREATE TABLE ingestion_run (
            id VARCHAR(26) PRIMARY KEY,
            repository_id VARCHAR(26) NOT NULL REFERENCES repository_registration(id) ON DELETE CASCADE,
            requested_scope VARCHAR(255) NOT NULL,
            resolved_scope_ref VARCHAR(255) NULL,
            resolved_head_sha VARCHAR(64) NULL,
            status VARCHAR(32) NOT NULL,
            started_at TIMESTAMPTZ NULL,
            finished_at TIMESTAMPTZ NULL,
            commits_discovered INT NOT NULL DEFAULT 0,
            commits_ingested INT NOT NULL DEFAULT 0,
            commits_skipped INT NOT NULL DEFAULT 0,
            files_discovered INT NOT NULL DEFAULT 0,
            files_ingested INT NOT NULL DEFAULT 0,
            conflict_detected BOOLEAN NOT NULL DEFAULT FALSE,
            error_category VARCHAR(64) NULL,
            safe_error_message TEXT NULL,
            git_adapter_version VARCHAR(128) NULL,
            config_snapshot JSONB NULL,
            created_at TIMESTAMPTZ NOT NULL
        )');
        $this->addSql('CREATE INDEX idx_ingestion_run_repository_created_at ON ingestion_run(repository_id, created_at DESC)');

        $this->addSql('CREATE TABLE commit_evidence (
            id VARCHAR(26) PRIMARY KEY,
            repository_id VARCHAR(26) NOT NULL REFERENCES repository_registration(id) ON DELETE CASCADE,
            ingestion_run_id VARCHAR(26) NOT NULL REFERENCES ingestion_run(id) ON DELETE CASCADE,
            commit_sha VARCHAR(64) NOT NULL,
            parent_shas JSONB NOT NULL,
            author_name TEXT NOT NULL,
            author_email TEXT NULL,
            authored_at_raw TEXT NOT NULL,
            authored_at_utc TIMESTAMPTZ NULL,
            committer_name TEXT NOT NULL,
            committer_email TEXT NULL,
            committed_at_raw TEXT NOT NULL,
            committed_at_utc TIMESTAMPTZ NULL,
            message TEXT NOT NULL,
            captured_at TIMESTAMPTZ NOT NULL,
            CONSTRAINT uq_commit_evidence_repo_sha UNIQUE (repository_id, commit_sha)
        )');
        $this->addSql('CREATE INDEX idx_commit_evidence_repo_captured_at ON commit_evidence(repository_id, captured_at DESC)');

        $this->addSql('CREATE TABLE file_change_evidence (
            id VARCHAR(26) PRIMARY KEY,
            repository_id VARCHAR(26) NOT NULL REFERENCES repository_registration(id) ON DELETE CASCADE,
            ingestion_run_id VARCHAR(26) NOT NULL REFERENCES ingestion_run(id) ON DELETE CASCADE,
            commit_sha VARCHAR(64) NOT NULL,
            ordinal INT NOT NULL,
            change_type VARCHAR(16) NOT NULL,
            old_path TEXT NULL,
            new_path TEXT NULL,
            additions INT NULL,
            deletions INT NULL,
            is_binary BOOLEAN NOT NULL DEFAULT FALSE,
            rename_score INT NULL,
            copy_score INT NULL,
            mode_before VARCHAR(32) NULL,
            mode_after VARCHAR(32) NULL,
            captured_at TIMESTAMPTZ NOT NULL,
            CONSTRAINT uq_file_change_deterministic UNIQUE (repository_id, commit_sha, ordinal)
        )');
        $this->addSql('CREATE INDEX idx_file_change_repo_commit ON file_change_evidence(repository_id, commit_sha)');

        $this->addSql('CREATE TABLE ingestion_watermark (
            id VARCHAR(26) PRIMARY KEY,
            repository_id VARCHAR(26) NOT NULL REFERENCES repository_registration(id) ON DELETE CASCADE,
            scope_ref VARCHAR(255) NOT NULL,
            last_ingested_commit_sha VARCHAR(64) NOT NULL,
            last_successful_run_id VARCHAR(26) NOT NULL REFERENCES ingestion_run(id) ON DELETE RESTRICT,
            updated_at TIMESTAMPTZ NOT NULL,
            status VARCHAR(32) NOT NULL DEFAULT \'active\',
            CONSTRAINT uq_ingestion_watermark_repo_scope UNIQUE (repository_id, scope_ref)
        )');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS ingestion_watermark');
        $this->addSql('DROP TABLE IF EXISTS file_change_evidence');
        $this->addSql('DROP TABLE IF EXISTS commit_evidence');
        $this->addSql('DROP TABLE IF EXISTS ingestion_run');
        $this->addSql('DROP TABLE IF EXISTS repository_alias');
        $this->addSql('DROP TABLE IF EXISTS repository_registration');
    }
}
