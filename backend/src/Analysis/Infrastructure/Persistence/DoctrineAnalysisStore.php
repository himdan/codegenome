<?php

declare(strict_types=1);

namespace App\Analysis\Infrastructure\Persistence;

use App\Analysis\Domain\Port\AnalysisStorePort;
use Doctrine\DBAL\Connection;

final class DoctrineAnalysisStore implements AnalysisStorePort
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function upsertProfile(array $profile, \DateTimeImmutable $now): array
    {
        $id = (string) $profile['id'];
        $this->connection->executeStatement(
            'INSERT INTO analysis_profile (id, fingerprint, registry_version, parser_bundle_version, python_version, grammar_versions, complexity_definition, formatting_rule_version, generated_rules_version, profile_payload, created_at)
             VALUES (:id, :fingerprint, :registry_version, :parser_bundle_version, :python_version, :grammar_versions, :complexity_definition, :formatting_rule_version, :generated_rules_version, :profile_payload, :created_at)
             ON CONFLICT (fingerprint) DO NOTHING',
            [
                'id' => $id,
                'fingerprint' => (string) $profile['fingerprint'],
                'registry_version' => (string) ($profile['payload']['registry_version'] ?? 'unknown'),
                'parser_bundle_version' => (string) ($profile['payload']['tree_sitter_version'] ?? 'unknown'),
                'python_version' => (string) ($profile['payload']['python_version'] ?? 'unknown'),
                'grammar_versions' => $profile['payload']['grammar_versions'] ?? [],
                'complexity_definition' => (string) ($profile['payload']['complexity_definition'] ?? 'structural_complexity_v1'),
                'formatting_rule_version' => (string) ($profile['payload']['formatting_rule_version'] ?? 'unknown'),
                'generated_rules_version' => (string) ($profile['payload']['generated_rules_version'] ?? 'unknown'),
                'profile_payload' => $profile['payload'],
                'created_at' => $now->format('Y-m-d H:i:sP'),
            ],
            ['grammar_versions' => 'json', 'profile_payload' => 'json'],
        );
        $row = $this->connection->fetchAssociative('SELECT * FROM analysis_profile WHERE fingerprint = ?', [(string) $profile['fingerprint']]);
        if ($row === false) {
            throw new \RuntimeException('Unable to persist analysis profile.');
        }

        return $row;
    }

    public function createRun(array $data, \DateTimeImmutable $now): array
    {
        $this->connection->executeStatement(
            'INSERT INTO analysis_run (
                id, repository_id, profile_id, trigger_type, execution_mode, analysis_mode, requested_scope,
                requested_commit_sha, from_commit_sha, resolved_head_sha, status, started_at, finished_at,
                actor, config_snapshot, parser_runtime_version, created_at
             ) VALUES (
                :id, :repository_id, :profile_id, :trigger_type, :execution_mode, :analysis_mode, :requested_scope,
                :requested_commit_sha, :from_commit_sha, :resolved_head_sha, :status, :started_at, :finished_at,
                :actor, :config_snapshot, :parser_runtime_version, :created_at
             )',
            [
                'id' => (string) $data['id'],
                'repository_id' => (string) $data['repository_id'],
                'profile_id' => (string) $data['profile_id'],
                'trigger_type' => (string) $data['trigger_type'],
                'execution_mode' => (string) $data['execution_mode'],
                'analysis_mode' => (string) $data['analysis_mode'],
                'requested_scope' => (string) $data['requested_scope'],
                'requested_commit_sha' => $this->nullable($data['requested_commit_sha'] ?? null),
                'from_commit_sha' => $this->nullable($data['from_commit_sha'] ?? null),
                'resolved_head_sha' => $this->nullable($data['resolved_head_sha'] ?? null),
                'status' => (string) $data['status'],
                'started_at' => $now->format('Y-m-d H:i:sP'),
                'finished_at' => null,
                'actor' => $this->nullable($data['actor'] ?? null),
                'config_snapshot' => json_encode($data['config_snapshot'] ?? [], JSON_THROW_ON_ERROR),
                'parser_runtime_version' => (string) ($data['parser_runtime_version'] ?? 'unknown'),
                'created_at' => $now->format('Y-m-d H:i:sP'),
            ],
            ['config_snapshot' => 'json'],
        );

        return $this->findRunById((string) $data['id']) ?? [];
    }

    /** @return array<string,mixed>|null */
    public function findRunById(string $runId): ?array
    {
        $row = $this->connection->fetchAssociative('SELECT * FROM analysis_run WHERE id = ?', [$runId]);

        return $row === false ? null : $row;
    }

    /** @param array<string,mixed> $data */
    public function markRunRunning(string $runId, array $data, \DateTimeImmutable $now): void
    {
        $this->connection->executeStatement(
            'UPDATE analysis_run SET status = :status, resolved_head_sha = :resolved_head_sha, from_commit_sha = :from_commit_sha, parser_runtime_version = :parser_runtime_version WHERE id = :id',
            [
                'id' => $runId,
                'status' => (string) ($data['status'] ?? 'running'),
                'resolved_head_sha' => $this->nullable($data['resolved_head_sha'] ?? null),
                'from_commit_sha' => $this->nullable($data['from_commit_sha'] ?? null),
                'parser_runtime_version' => (string) ($data['parser_runtime_version'] ?? 'unknown'),
            ],
        );
    }

    /** @param array<string,mixed> $data */
    public function markRunTerminal(string $runId, string $status, array $data, \DateTimeImmutable $now): void
    {
        $this->connection->executeStatement(
            'UPDATE analysis_run SET status = :status, finished_at = :finished_at,
                commits_discovered = :commits_discovered, commits_analyzed = :commits_analyzed, commits_skipped = :commits_skipped,
                files_total = :files_total, files_analyzed = :files_analyzed, files_reused = :files_reused,
                files_unsupported = :files_unsupported, files_not_analyzable = :files_not_analyzable,
                files_failed = :files_failed, files_generated = :files_generated,
                formatting_only_files = :formatting_only_files, semantic_change_files = :semantic_change_files,
                unknown_formatting_files = :unknown_formatting_files, entity_count = :entity_count,
                raw_loc_completeness = :raw_loc_completeness, authored_loc_completeness = :authored_loc_completeness,
                error_category = :error_category, safe_error_message = :safe_error_message, parser_artifact_ref = :parser_artifact_ref
             WHERE id = :id',
            [
                'id' => $runId,
                'status' => $status,
                'finished_at' => $now->format('Y-m-d H:i:sP'),
                'commits_discovered' => (int) ($data['commits_discovered'] ?? 0),
                'commits_analyzed' => (int) ($data['commits_analyzed'] ?? 0),
                'commits_skipped' => (int) ($data['commits_skipped'] ?? 0),
                'files_total' => (int) ($data['files_total'] ?? 0),
                'files_analyzed' => (int) ($data['files_analyzed'] ?? 0),
                'files_reused' => (int) ($data['files_reused'] ?? 0),
                'files_unsupported' => (int) ($data['files_unsupported'] ?? 0),
                'files_not_analyzable' => (int) ($data['files_not_analyzable'] ?? 0),
                'files_failed' => (int) ($data['files_failed'] ?? 0),
                'files_generated' => (int) ($data['files_generated'] ?? 0),
                'formatting_only_files' => (int) ($data['formatting_only_files'] ?? 0),
                'semantic_change_files' => (int) ($data['semantic_change_files'] ?? 0),
                'unknown_formatting_files' => (int) ($data['unknown_formatting_files'] ?? 0),
                'entity_count' => (int) ($data['entity_count'] ?? 0),
                'raw_loc_completeness' => (string) ($data['raw_loc_completeness'] ?? 'unknown'),
                'authored_loc_completeness' => (string) ($data['authored_loc_completeness'] ?? 'unknown'),
                'error_category' => $this->nullable($data['error_category'] ?? null),
                'safe_error_message' => $this->nullable($data['safe_error_message'] ?? null),
                'parser_artifact_ref' => $this->nullable($data['parser_artifact_ref'] ?? null),
            ],
        );
    }

    /** @return array<string,mixed>|null */
    public function findWatermark(string $repositoryId, string $scopeRef): ?array
    {
        $row = $this->connection->fetchAssociative(
            'SELECT * FROM analysis_watermark WHERE repository_id = ? AND scope_ref = ?',
            [$repositoryId, $scopeRef],
        );

        return $row === false ? null : $row;
    }

    public function upsertWatermark(string $repositoryId, string $scopeRef, string $commitSha, string $runId, string $profileId, \DateTimeImmutable $now): void
    {
        $this->connection->executeStatement(
            'INSERT INTO analysis_watermark (id, repository_id, scope_ref, last_analyzed_commit_sha, last_successful_run_id, profile_id, updated_at)
             VALUES (:id, :repository_id, :scope_ref, :commit_sha, :run_id, :profile_id, :updated_at)
             ON CONFLICT (repository_id, scope_ref) DO UPDATE SET
                last_analyzed_commit_sha = EXCLUDED.last_analyzed_commit_sha,
                last_successful_run_id = EXCLUDED.last_successful_run_id,
                profile_id = EXCLUDED.profile_id,
                updated_at = EXCLUDED.updated_at',
            [
                'id' => $this->ulid(),
                'repository_id' => $repositoryId,
                'scope_ref' => $scopeRef,
                'commit_sha' => $commitSha,
                'run_id' => $runId,
                'profile_id' => $profileId,
                'updated_at' => $now->format('Y-m-d H:i:sP'),
            ],
        );
    }

    /** @return array<string,mixed>|null */
    public function findFileAnalysis(string $repositoryId, string $path, string $blobSha, string $profileId): ?array
    {
        $row = $this->connection->fetchAssociative(
            'SELECT * FROM file_analysis WHERE repository_id = ? AND path = ? AND blob_sha = ? AND profile_id = ?',
            [$repositoryId, $path, $blobSha, $profileId],
        );

        return $row === false ? null : $row;
    }

    /**
     * @param array<string,mixed> $commit
     * @param list<array<string,mixed>> $fileAnalyses
     * @param list<array<string,mixed>> $commitFiles
     * @param list<array<string,mixed>> $entities
     */
    public function persistCommitAnalysis(array $commit, array $fileAnalyses, array $commitFiles, array $entities): void
    {
        $this->connection->executeStatement(
            'INSERT INTO analysis_commit (id, analysis_run_id, repository_id, commit_sha, parent_sha, tree_fingerprint,
                files_total, files_analyzed, files_reused, files_unsupported, files_not_analyzable, files_failed, files_generated,
                raw_total_lines, raw_blank_lines, raw_comment_lines, raw_code_lines, raw_loc_completeness,
                authored_total_lines, authored_blank_lines, authored_comment_lines, authored_code_lines, authored_loc_completeness,
                entity_count, formatting_only_files, semantic_change_files, unknown_formatting_files, created_at)
             VALUES (:id, :analysis_run_id, :repository_id, :commit_sha, :parent_sha, :tree_fingerprint,
                :files_total, :files_analyzed, :files_reused, :files_unsupported, :files_not_analyzable, :files_failed, :files_generated,
                :raw_total_lines, :raw_blank_lines, :raw_comment_lines, :raw_code_lines, :raw_loc_completeness,
                :authored_total_lines, :authored_blank_lines, :authored_comment_lines, :authored_code_lines, :authored_loc_completeness,
                :entity_count, :formatting_only_files, :semantic_change_files, :unknown_formatting_files, :created_at)
             ON CONFLICT (analysis_run_id, commit_sha) DO UPDATE SET tree_fingerprint = EXCLUDED.tree_fingerprint',
            $this->commitParams($commit),
        );

        foreach ($fileAnalyses as $file) {
            $this->connection->executeStatement(
                'INSERT INTO file_analysis (id, repository_id, profile_id, analysis_run_id, first_analyzed_commit_sha,
                    path, blob_sha, language, language_basis, language_evidence, status, status_reason, is_binary, encoding,
                    total_lines, blank_lines, comment_lines, code_lines, loc_exactness, loc_basis, loc_evidence,
                    entity_status, entity_count, parser_name, grammar_name, grammar_version, ast_fingerprint,
                    structural_fingerprint, embedded_regions_unknown, generated_label, generated_basis, generated_evidence, created_at)
                 VALUES (:id, :repository_id, :profile_id, :analysis_run_id, :first_analyzed_commit_sha,
                    :path, :blob_sha, :language, :language_basis, :language_evidence, :status, :status_reason, :is_binary, :encoding,
                    :total_lines, :blank_lines, :comment_lines, :code_lines, :loc_exactness, :loc_basis, :loc_evidence,
                    :entity_status, :entity_count, :parser_name, :grammar_name, :grammar_version, :ast_fingerprint,
                    :structural_fingerprint, :embedded_regions_unknown, :generated_label, :generated_basis, :generated_evidence, :created_at)
                 ON CONFLICT (repository_id, path, blob_sha, profile_id) DO NOTHING',
                $this->fileParams($file),
            );
        }

        foreach ($commitFiles as $cf) {
            $this->connection->executeStatement(
                'INSERT INTO analysis_commit_file (id, analysis_run_id, analysis_commit_id, repository_id, commit_sha,
                    path, old_path, change_type, blob_sha, parent_blob_sha, file_analysis_id, reused,
                    formatting_label, formatting_basis, formatting_evidence, created_at)
                 VALUES (:id, :analysis_run_id, :analysis_commit_id, :repository_id, :commit_sha,
                    :path, :old_path, :change_type, :blob_sha, :parent_blob_sha, :file_analysis_id, :reused,
                    :formatting_label, :formatting_basis, :formatting_evidence, :created_at)
                 ON CONFLICT (analysis_commit_id, path, change_type) DO NOTHING',
                $this->commitFileParams($cf),
            );
        }

        foreach ($entities as $entity) {
            $this->connection->executeStatement(
                'INSERT INTO structural_entity (id, file_analysis_id, parent_entity_id, ordinal, kind, name, qualified_name,
                    start_line, start_column, end_line, end_column, branch_points, max_nesting_depth,
                    complexity_value, complexity_definition, evidence_type, created_at)
                 VALUES (:id, :file_analysis_id, :parent_entity_id, :ordinal, :kind, :name, :qualified_name,
                    :start_line, :start_column, :end_line, :end_column, :branch_points, :max_nesting_depth,
                    :complexity_value, :complexity_definition, :evidence_type, :created_at)
                 ON CONFLICT (file_analysis_id, ordinal) DO NOTHING',
                $this->entityParams($entity),
            );
        }
    }

    /**
     * @param array<string,mixed> $commit
     * @return array<string,mixed>
     */
    private function commitParams(array $commit): array
    {
        return [
            'id' => (string) $commit['id'],
            'analysis_run_id' => (string) $commit['analysis_run_id'],
            'repository_id' => (string) $commit['repository_id'],
            'commit_sha' => (string) $commit['commit_sha'],
            'parent_sha' => $this->nullable($commit['parent_sha'] ?? null),
            'tree_fingerprint' => (string) $commit['tree_fingerprint'],
            'files_total' => (int) $commit['files_total'],
            'files_analyzed' => (int) $commit['files_analyzed'],
            'files_reused' => (int) $commit['files_reused'],
            'files_unsupported' => (int) $commit['files_unsupported'],
            'files_not_analyzable' => (int) $commit['files_not_analyzable'],
            'files_failed' => (int) $commit['files_failed'],
            'files_generated' => (int) $commit['files_generated'],
            'raw_total_lines' => (int) $commit['raw_total_lines'],
            'raw_blank_lines' => (int) $commit['raw_blank_lines'],
            'raw_comment_lines' => (int) $commit['raw_comment_lines'],
            'raw_code_lines' => (int) $commit['raw_code_lines'],
            'raw_loc_completeness' => (string) $commit['raw_loc_completeness'],
            'authored_total_lines' => (int) $commit['authored_total_lines'],
            'authored_blank_lines' => (int) $commit['authored_blank_lines'],
            'authored_comment_lines' => (int) $commit['authored_comment_lines'],
            'authored_code_lines' => (int) $commit['authored_code_lines'],
            'authored_loc_completeness' => (string) $commit['authored_loc_completeness'],
            'entity_count' => (int) $commit['entity_count'],
            'formatting_only_files' => (int) $commit['formatting_only_files'],
            'semantic_change_files' => (int) $commit['semantic_change_files'],
            'unknown_formatting_files' => (int) $commit['unknown_formatting_files'],
            'created_at' => (string) $commit['created_at'],
        ];
    }

    /**
     * @param array<string,mixed> $file
     * @return array<string,mixed>
     */
    private function fileParams(array $file): array
    {
        return [
            'id' => (string) $file['id'],
            'repository_id' => (string) $file['repository_id'],
            'profile_id' => (string) $file['profile_id'],
            'analysis_run_id' => (string) $file['analysis_run_id'],
            'first_analyzed_commit_sha' => (string) $file['first_analyzed_commit_sha'],
            'path' => (string) $file['path'],
            'blob_sha' => (string) $file['blob_sha'],
            'language' => $this->nullable($file['language'] ?? null),
            'language_basis' => $this->nullable($file['language_basis'] ?? null),
            'language_evidence' => $this->nullable($file['language_evidence'] ?? null),
            'status' => (string) $file['status'],
            'status_reason' => $this->nullable($file['status_reason'] ?? null),
            'is_binary' => (bool) ($file['is_binary'] ?? false) ? 1 : 0,
            'encoding' => $this->nullable($file['encoding'] ?? null),
            'total_lines' => $this->nullable($file['total_lines'] ?? null),
            'blank_lines' => $this->nullable($file['blank_lines'] ?? null),
            'comment_lines' => $this->nullable($file['comment_lines'] ?? null),
            'code_lines' => $this->nullable($file['code_lines'] ?? null),
            'loc_exactness' => $this->nullable($file['loc_exactness'] ?? null),
            'loc_basis' => $this->nullable($file['loc_basis'] ?? null),
            'loc_evidence' => $this->nullable($file['loc_evidence'] ?? null),
            'entity_status' => (string) ($file['entity_status'] ?? 'unknown'),
            'entity_count' => (int) ($file['entity_count'] ?? 0),
            'parser_name' => $this->nullable($file['parser_name'] ?? null),
            'grammar_name' => $this->nullable($file['grammar_name'] ?? null),
            'grammar_version' => $this->nullable($file['grammar_version'] ?? null),
            'ast_fingerprint' => $this->nullable($file['ast_fingerprint'] ?? null),
            'structural_fingerprint' => $this->nullable($file['structural_fingerprint'] ?? null),
            'embedded_regions_unknown' => (bool) ($file['embedded_regions_unknown'] ?? false) ? 1 : 0,
            'generated_label' => (string) ($file['generated_label'] ?? 'unknown'),
            'generated_basis' => $this->nullable($file['generated_basis'] ?? null),
            'generated_evidence' => $this->nullable($file['generated_evidence'] ?? null),
            'created_at' => (string) $file['created_at'],
        ];
    }

    /**
     * @param array<string,mixed> $cf
     * @return array<string,mixed>
     */
    private function commitFileParams(array $cf): array
    {
        return [
            'id' => (string) $cf['id'],
            'analysis_run_id' => (string) $cf['analysis_run_id'],
            'analysis_commit_id' => (string) $cf['analysis_commit_id'],
            'repository_id' => (string) $cf['repository_id'],
            'commit_sha' => (string) $cf['commit_sha'],
            'path' => (string) $cf['path'],
            'old_path' => $this->nullable($cf['old_path'] ?? null),
            'change_type' => (string) $cf['change_type'],
            'blob_sha' => (string) $cf['blob_sha'],
            'parent_blob_sha' => $this->nullable($cf['parent_blob_sha'] ?? null),
            'file_analysis_id' => (string) $cf['file_analysis_id'],
            'reused' => (bool) ($cf['reused'] ?? false) ? 1 : 0,
            'formatting_label' => (string) ($cf['formatting_label'] ?? 'unknown'),
            'formatting_basis' => $this->nullable($cf['formatting_basis'] ?? null),
            'formatting_evidence' => $this->nullable($cf['formatting_evidence'] ?? null),
            'created_at' => (string) $cf['created_at'],
        ];
    }

    /**
     * @param array<string,mixed> $e
     * @return array<string,mixed>
     */
    private function entityParams(array $e): array
    {
        return [
            'id' => (string) $e['id'],
            'file_analysis_id' => (string) $e['file_analysis_id'],
            'parent_entity_id' => $this->nullable($e['parent_entity_id'] ?? null),
            'ordinal' => (int) $e['ordinal'],
            'kind' => (string) $e['kind'],
            'name' => (string) $e['name'],
            'qualified_name' => (string) $e['qualified_name'],
            'start_line' => (int) $e['start_line'],
            'start_column' => (int) $e['start_column'],
            'end_line' => (int) $e['end_line'],
            'end_column' => (int) $e['end_column'],
            'branch_points' => (int) $e['branch_points'],
            'max_nesting_depth' => (int) $e['max_nesting_depth'],
            'complexity_value' => (int) $e['complexity_value'],
            'complexity_definition' => (string) $e['complexity_definition'],
            'evidence_type' => (string) ($e['evidence_type'] ?? 'observed'),
            'created_at' => (string) $e['created_at'],
        ];
    }

    /**
     * @template T
     * @param callable():T $callback
     * @return T
     */
    public function transactional(callable $callback): mixed
    {
        /** @var \Closure(\Doctrine\DBAL\Connection):T $wrapped */
        $wrapped = static fn (\Doctrine\DBAL\Connection $connection): mixed => $callback();

        return $this->connection->transactional($wrapped);
    }

    private function nullable(mixed $value): ?string
    {
        return $value === null ? null : (string) $value;
    }

    private function ulid(): string
    {
        $bytes = random_bytes(16);
        return 'an_' . bin2hex($bytes);
    }
}
