<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version202612180005CreateLineageSchema extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create lineage bounded-context schema (entities, events, runs, watermarks)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE lineage_entity (
            id VARCHAR(64) NOT NULL,
            repository_id VARCHAR(64) NOT NULL,
            profile_id VARCHAR(64) NOT NULL,
            kind VARCHAR(64) NOT NULL,
            first_seen_commit_sha VARCHAR(64) NOT NULL,
            last_seen_commit_sha VARCHAR(64) NOT NULL,
            path VARCHAR(2048) NOT NULL,
            qualified_name VARCHAR(1024) NOT NULL,
            entity_fingerprint CHAR(64) NOT NULL,
            created_at TIMESTAMP(0) WITH TIME ZONE NOT NULL,
            updated_at TIMESTAMP(0) WITH TIME ZONE NOT NULL,
            PRIMARY KEY(id)
        )');
        $this->addSql('CREATE UNIQUE INDEX uniq_lineage_entity_scope ON lineage_entity (repository_id, profile_id, id)');
        $this->addSql('CREATE INDEX idx_lineage_entity_lookup ON lineage_entity (repository_id, profile_id, path, kind, qualified_name)');

        $this->addSql('CREATE TABLE lineage_run (
            id VARCHAR(64) NOT NULL,
            repository_id VARCHAR(64) NOT NULL,
            profile_id VARCHAR(64) NOT NULL,
            rule_version VARCHAR(64) NOT NULL,
            status VARCHAR(32) NOT NULL,
            from_commit_sha VARCHAR(64) DEFAULT NULL,
            to_commit_sha VARCHAR(64) DEFAULT NULL,
            commits_scanned INT NOT NULL DEFAULT 0,
            entities_seen INT NOT NULL DEFAULT 0,
            events_created INT NOT NULL DEFAULT 0,
            ambiguous_events INT NOT NULL DEFAULT 0,
            unlinked_events INT NOT NULL DEFAULT 0,
            error_category VARCHAR(64) DEFAULT NULL,
            safe_error_message TEXT DEFAULT NULL,
            started_at TIMESTAMP(0) WITH TIME ZONE NOT NULL,
            finished_at TIMESTAMP(0) WITH TIME ZONE DEFAULT NULL,
            PRIMARY KEY(id)
        )');
        $this->addSql('CREATE INDEX idx_lineage_run_repo ON lineage_run (repository_id, profile_id, started_at DESC)');

        $this->addSql('CREATE TABLE lineage_event (
            id VARCHAR(64) NOT NULL,
            lineage_run_id VARCHAR(64) NOT NULL,
            repository_id VARCHAR(64) NOT NULL,
            profile_id VARCHAR(64) NOT NULL,
            commit_sha VARCHAR(64) NOT NULL,
            parent_commit_sha VARCHAR(64) DEFAULT NULL,
            event_type VARCHAR(32) NOT NULL,
            evidence_type VARCHAR(32) NOT NULL,
            confidence NUMERIC(4,3) NOT NULL,
            rule_version VARCHAR(64) NOT NULL,
            source_entity_id VARCHAR(64) DEFAULT NULL,
            target_entity_id VARCHAR(64) DEFAULT NULL,
            source_path VARCHAR(2048) DEFAULT NULL,
            target_path VARCHAR(2048) DEFAULT NULL,
            source_qualified_name VARCHAR(1024) DEFAULT NULL,
            target_qualified_name VARCHAR(1024) DEFAULT NULL,
            source_fingerprint CHAR(64) DEFAULT NULL,
            target_fingerprint CHAR(64) DEFAULT NULL,
            candidates JSONB DEFAULT NULL,
            created_at TIMESTAMP(0) WITH TIME ZONE NOT NULL,
            PRIMARY KEY(id)
        )');
        $this->addSql('CREATE INDEX idx_lineage_event_repo_commit ON lineage_event (repository_id, profile_id, commit_sha)');
        $this->addSql('CREATE INDEX idx_lineage_event_target ON lineage_event (target_entity_id)');
        $this->addSql('CREATE INDEX idx_lineage_event_source ON lineage_event (source_entity_id)');

        $this->addSql('CREATE TABLE lineage_watermark (
            id VARCHAR(64) NOT NULL,
            repository_id VARCHAR(64) NOT NULL,
            profile_id VARCHAR(64) NOT NULL,
            last_commit_sha VARCHAR(64) NOT NULL,
            last_lineage_run_id VARCHAR(64) NOT NULL,
            updated_at TIMESTAMP(0) WITH TIME ZONE NOT NULL,
            PRIMARY KEY(id)
        )');
        $this->addSql('CREATE UNIQUE INDEX uniq_lineage_watermark ON lineage_watermark (repository_id, profile_id)');
    }

    public function down(Schema $schema): void
    {
        foreach (['lineage_event', 'lineage_entity', 'lineage_run', 'lineage_watermark'] as $table) {
            $this->addSql(sprintf('DROP TABLE IF EXISTS %s', $table));
        }
    }
}
