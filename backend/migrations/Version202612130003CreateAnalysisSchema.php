<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version202612130003CreateAnalysisSchema extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create analysis bounded-context schema (profiles, runs, commits, files, entities, watermarks)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE analysis_profile (
            id VARCHAR(64) NOT NULL,
            fingerprint CHAR(64) NOT NULL,
            registry_version VARCHAR(128) NOT NULL,
            parser_bundle_version VARCHAR(128) NOT NULL,
            python_version VARCHAR(64) NOT NULL,
            grammar_versions JSONB NOT NULL,
            complexity_definition VARCHAR(128) NOT NULL,
            formatting_rule_version VARCHAR(128) NOT NULL,
            generated_rules_version VARCHAR(128) NOT NULL,
            profile_payload JSONB NOT NULL,
            created_at TIMESTAMP(0) WITH TIME ZONE NOT NULL,
            PRIMARY KEY(id)
        )');
        $this->addSql('CREATE UNIQUE INDEX uniq_analysis_profile_fp ON analysis_profile (fingerprint)');

        $this->addSql('CREATE TABLE analysis_run (
            id VARCHAR(64) NOT NULL,
            repository_id VARCHAR(64) NOT NULL,
            profile_id VARCHAR(64) NOT NULL,
            trigger_type VARCHAR(32) NOT NULL,
            execution_mode VARCHAR(32) NOT NULL,
            analysis_mode VARCHAR(32) NOT NULL,
            requested_scope VARCHAR(64) NOT NULL,
            requested_commit_sha VARCHAR(64) DEFAULT NULL,
            from_commit_sha VARCHAR(64) DEFAULT NULL,
            resolved_head_sha VARCHAR(64) DEFAULT NULL,
            status VARCHAR(32) NOT NULL,
            started_at TIMESTAMP(0) WITH TIME ZONE DEFAULT NULL,
            finished_at TIMESTAMP(0) WITH TIME ZONE DEFAULT NULL,
            actor VARCHAR(128) DEFAULT NULL,
            config_snapshot JSONB NOT NULL,
            parser_runtime_version VARCHAR(128) NOT NULL,
            commits_discovered INT NOT NULL DEFAULT 0,
            commits_analyzed INT NOT NULL DEFAULT 0,
            commits_skipped INT NOT NULL DEFAULT 0,
            files_total INT NOT NULL DEFAULT 0,
            files_analyzed INT NOT NULL DEFAULT 0,
            files_reused INT NOT NULL DEFAULT 0,
            files_unsupported INT NOT NULL DEFAULT 0,
            files_not_analyzable INT NOT NULL DEFAULT 0,
            files_failed INT NOT NULL DEFAULT 0,
            files_generated INT NOT NULL DEFAULT 0,
            formatting_only_files INT NOT NULL DEFAULT 0,
            semantic_change_files INT NOT NULL DEFAULT 0,
            unknown_formatting_files INT NOT NULL DEFAULT 0,
            entity_count INT NOT NULL DEFAULT 0,
            raw_loc_completeness VARCHAR(32) NOT NULL DEFAULT \'unknown\',
            authored_loc_completeness VARCHAR(32) NOT NULL DEFAULT \'unknown\',
            error_category VARCHAR(64) DEFAULT NULL,
            safe_error_message TEXT DEFAULT NULL,
            parser_artifact_ref VARCHAR(512) DEFAULT NULL,
            created_at TIMESTAMP(0) WITH TIME ZONE NOT NULL,
            PRIMARY KEY(id)
        )');
        $this->addSql('CREATE INDEX idx_analysis_run_repo ON analysis_run (repository_id, created_at DESC)');

        $this->addSql('CREATE TABLE file_analysis (
            id VARCHAR(64) NOT NULL,
            repository_id VARCHAR(64) NOT NULL,
            profile_id VARCHAR(64) NOT NULL,
            analysis_run_id VARCHAR(64) NOT NULL,
            first_analyzed_commit_sha VARCHAR(64) NOT NULL,
            path VARCHAR(2048) NOT NULL,
            blob_sha VARCHAR(64) NOT NULL,
            language VARCHAR(64) DEFAULT NULL,
            language_basis VARCHAR(64) DEFAULT NULL,
            language_evidence VARCHAR(32) DEFAULT NULL,
            status VARCHAR(32) NOT NULL,
            status_reason VARCHAR(512) DEFAULT NULL,
            is_binary BOOLEAN NOT NULL DEFAULT FALSE,
            encoding VARCHAR(64) DEFAULT NULL,
            total_lines INT DEFAULT NULL,
            blank_lines INT DEFAULT NULL,
            comment_lines INT DEFAULT NULL,
            code_lines INT DEFAULT NULL,
            loc_exactness VARCHAR(32) DEFAULT NULL,
            loc_basis VARCHAR(128) DEFAULT NULL,
            loc_evidence VARCHAR(32) DEFAULT NULL,
            entity_status VARCHAR(32) NOT NULL DEFAULT \'unknown\',
            entity_count INT NOT NULL DEFAULT 0,
            parser_name VARCHAR(64) DEFAULT NULL,
            grammar_name VARCHAR(64) DEFAULT NULL,
            grammar_version VARCHAR(64) DEFAULT NULL,
            ast_fingerprint CHAR(64) DEFAULT NULL,
            structural_fingerprint CHAR(64) DEFAULT NULL,
            embedded_regions_unknown BOOLEAN NOT NULL DEFAULT FALSE,
            generated_label VARCHAR(32) NOT NULL DEFAULT \'unknown\',
            generated_basis VARCHAR(128) DEFAULT NULL,
            generated_evidence TEXT DEFAULT NULL,
            created_at TIMESTAMP(0) WITH TIME ZONE NOT NULL,
            PRIMARY KEY(id)
        )');
        $this->addSql('CREATE UNIQUE INDEX uniq_file_analysis_identity ON file_analysis (repository_id, path, blob_sha, profile_id)');

        $this->addSql('CREATE TABLE analysis_commit (
            id VARCHAR(64) NOT NULL,
            analysis_run_id VARCHAR(64) NOT NULL,
            repository_id VARCHAR(64) NOT NULL,
            commit_sha VARCHAR(64) NOT NULL,
            parent_sha VARCHAR(64) DEFAULT NULL,
            tree_fingerprint CHAR(64) NOT NULL,
            files_total INT NOT NULL DEFAULT 0,
            files_analyzed INT NOT NULL DEFAULT 0,
            files_reused INT NOT NULL DEFAULT 0,
            files_unsupported INT NOT NULL DEFAULT 0,
            files_not_analyzable INT NOT NULL DEFAULT 0,
            files_failed INT NOT NULL DEFAULT 0,
            files_generated INT NOT NULL DEFAULT 0,
            raw_total_lines INT NOT NULL DEFAULT 0,
            raw_blank_lines INT NOT NULL DEFAULT 0,
            raw_comment_lines INT NOT NULL DEFAULT 0,
            raw_code_lines INT NOT NULL DEFAULT 0,
            raw_loc_completeness VARCHAR(32) NOT NULL DEFAULT \'unknown\',
            authored_total_lines INT NOT NULL DEFAULT 0,
            authored_blank_lines INT NOT NULL DEFAULT 0,
            authored_comment_lines INT NOT NULL DEFAULT 0,
            authored_code_lines INT NOT NULL DEFAULT 0,
            authored_loc_completeness VARCHAR(32) NOT NULL DEFAULT \'unknown\',
            entity_count INT NOT NULL DEFAULT 0,
            formatting_only_files INT NOT NULL DEFAULT 0,
            semantic_change_files INT NOT NULL DEFAULT 0,
            unknown_formatting_files INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP(0) WITH TIME ZONE NOT NULL,
            PRIMARY KEY(id)
        )');
        $this->addSql('CREATE UNIQUE INDEX uniq_analysis_commit_run ON analysis_commit (analysis_run_id, commit_sha)');

        $this->addSql('CREATE TABLE analysis_commit_file (
            id VARCHAR(64) NOT NULL,
            analysis_run_id VARCHAR(64) NOT NULL,
            analysis_commit_id VARCHAR(64) NOT NULL,
            repository_id VARCHAR(64) NOT NULL,
            commit_sha VARCHAR(64) NOT NULL,
            path VARCHAR(2048) NOT NULL,
            old_path VARCHAR(2048) DEFAULT NULL,
            change_type VARCHAR(32) NOT NULL,
            blob_sha VARCHAR(64) NOT NULL,
            parent_blob_sha VARCHAR(64) DEFAULT NULL,
            file_analysis_id VARCHAR(64) NOT NULL,
            reused BOOLEAN NOT NULL DEFAULT FALSE,
            formatting_label VARCHAR(32) NOT NULL DEFAULT \'unknown\',
            formatting_basis VARCHAR(128) DEFAULT NULL,
            formatting_evidence TEXT DEFAULT NULL,
            created_at TIMESTAMP(0) WITH TIME ZONE NOT NULL,
            PRIMARY KEY(id)
        )');
        $this->addSql('CREATE UNIQUE INDEX uniq_analysis_commit_file ON analysis_commit_file (analysis_commit_id, path, change_type)');

        $this->addSql('CREATE TABLE structural_entity (
            id VARCHAR(64) NOT NULL,
            file_analysis_id VARCHAR(64) NOT NULL,
            parent_entity_id VARCHAR(64) DEFAULT NULL,
            ordinal INT NOT NULL,
            kind VARCHAR(64) NOT NULL,
            name VARCHAR(512) NOT NULL,
            qualified_name VARCHAR(1024) NOT NULL,
            start_line INT NOT NULL,
            start_column INT NOT NULL,
            end_line INT NOT NULL,
            end_column INT NOT NULL,
            branch_points INT NOT NULL DEFAULT 0,
            max_nesting_depth INT NOT NULL DEFAULT 0,
            complexity_value INT NOT NULL DEFAULT 1,
            complexity_definition VARCHAR(128) NOT NULL,
            evidence_type VARCHAR(32) NOT NULL DEFAULT \'observed\',
            created_at TIMESTAMP(0) WITH TIME ZONE NOT NULL,
            PRIMARY KEY(id)
        )');
        $this->addSql('CREATE UNIQUE INDEX uniq_structural_entity_ordinal ON structural_entity (file_analysis_id, ordinal)');

        $this->addSql('CREATE TABLE analysis_watermark (
            id VARCHAR(64) NOT NULL,
            repository_id VARCHAR(64) NOT NULL,
            scope_ref VARCHAR(64) NOT NULL,
            last_analyzed_commit_sha VARCHAR(64) NOT NULL,
            last_successful_run_id VARCHAR(64) NOT NULL,
            profile_id VARCHAR(64) NOT NULL,
            updated_at TIMESTAMP(0) WITH TIME ZONE NOT NULL,
            PRIMARY KEY(id)
        )');
        $this->addSql('CREATE UNIQUE INDEX uniq_analysis_watermark ON analysis_watermark (repository_id, scope_ref)');
    }

    public function down(Schema $schema): void
    {
        foreach (['analysis_watermark', 'structural_entity', 'analysis_commit_file', 'analysis_commit', 'file_analysis', 'analysis_run', 'analysis_profile'] as $table) {
            $this->addSql(sprintf('DROP TABLE IF EXISTS %s', $table));
        }
    }
}
