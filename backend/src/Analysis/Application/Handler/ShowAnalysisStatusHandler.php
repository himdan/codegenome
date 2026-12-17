<?php

declare(strict_types=1);

namespace App\Analysis\Application\Handler;

use App\Analysis\Domain\Port\AnalysisStorePort;
use App\Analysis\Domain\Port\RepositoryEvidencePort;
use Doctrine\DBAL\Connection;

final class ShowAnalysisStatusHandler
{
    public function __construct(
        private readonly Connection $connection,
        private readonly AnalysisStorePort $store,
        private readonly RepositoryEvidencePort $evidence,
    ) {
    }

    /**
     * @param array<string,mixed> $options
     * @return array<string,mixed>
     */
    public function handle(?string $repositoryReference, ?string $runId, ?string $commitSha, array $options = []): array
    {
        if ($runId !== null) {
            $run = $this->store->findRunById($runId);
            if ($run === null) {
                return ['error' => ['category' => 'validation', 'message' => 'Analysis run not found.']];
            }

            return $this->runPayload($run, $options);
        }
        $repo = $repositoryReference !== null ? $this->evidence->findRepository($repositoryReference) : null;
        if ($repo === null) {
            return ['error' => ['category' => 'validation', 'message' => 'Repository not found or not registered.']];
        }
        $repositoryId = (string) $repo['id'];
        if ($commitSha !== null) {
            $row = $this->connection->fetchAssociative(
                'SELECT c.*, r.profile_id, r.status AS run_status FROM analysis_commit c JOIN analysis_run r ON r.id = c.analysis_run_id WHERE c.repository_id = ? AND c.commit_sha = ? ORDER BY r.created_at DESC LIMIT 1',
                [$repositoryId, $commitSha],
            );
            if ($row === false) {
                return ['error' => ['category' => 'validation', 'message' => 'No analysis found for that commit.']];
            }
            $payload = [
                'repository' => ['id' => $repositoryId],
                'commit' => $this->commitPayload($row),
                'status' => (string) $row['run_status'],
            ];
            if (($options['files'] ?? false) === true) {
                $payload['files'] = $this->filesPayload((string) $row['id'], $options);
            }
            return $payload;
        }
        $runRows = $this->connection->fetchAllAssociative(
            'SELECT * FROM analysis_run WHERE repository_id = ? ORDER BY created_at DESC LIMIT 1',
            [$repositoryId],
        );
        if ($runRows === []) {
            return ['error' => ['category' => 'validation', 'message' => 'No analysis has been run for this repository.']];
        }
        $payload = $this->runPayload($runRows[0], $options);
        $payload['repository'] = ['id' => $repositoryId, 'source_reference' => $repo['source_reference'] ?? null];
        $commits = $this->connection->fetchAllAssociative('SELECT * FROM analysis_commit WHERE analysis_run_id = ? ORDER BY created_at DESC', [(string) $runRows[0]['id']]);
        $payload['commits'] = array_map(fn (array $row): array => $this->commitPayload($row), $commits);
        return $payload;
    }

    /**
     * @param array<string,mixed> $run
     * @param array<string,mixed> $options
     * @return array<string,mixed>
     */
    private function runPayload(array $run, array $options): array
    {
        $payload = [
            'run' => [
                'id' => (string) $run['id'],
                'status' => (string) $run['status'],
                'analysis_mode' => (string) $run['analysis_mode'],
                'requested_scope' => (string) $run['requested_scope'],
                'requested_commit_sha' => $run['requested_commit_sha'] ?? null,
                'resolved_head_sha' => $run['resolved_head_sha'] ?? null,
                'profile_id' => (string) $run['profile_id'],
                'parser_runtime_version' => (string) $run['parser_runtime_version'],
                'started_at' => $run['started_at'] ?? null,
                'finished_at' => $run['finished_at'] ?? null,
                'counts' => $this->runCounts($run),
                'completeness' => [
                    'raw_loc' => (string) $run['raw_loc_completeness'],
                    'authored_loc' => (string) $run['authored_loc_completeness'],
                ],
                'error' => $run['error_category'] === null ? null : [
                    'category' => (string) $run['error_category'],
                    'message' => (string) $run['safe_error_message'],
                ],
                'parser_artifact_ref' => $run['parser_artifact_ref'] ?? null,
            ],
            'versions' => $this->profileVersions((string) $run['profile_id']),
        ];
        return $payload;
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private function commitPayload(array $row): array
    {
        return [
            'id' => (string) $row['id'],
            'commit_sha' => (string) $row['commit_sha'],
            'parent_sha' => $row['parent_sha'] ?? null,
            'tree_fingerprint' => (string) $row['tree_fingerprint'],
            'files_total' => (int) $row['files_total'],
            'files_analyzed' => (int) $row['files_analyzed'],
            'files_reused' => (int) $row['files_reused'],
            'raw' => [
                'total_lines' => (int) $row['raw_total_lines'],
                'blank_lines' => (int) $row['raw_blank_lines'],
                'comment_lines' => (int) $row['raw_comment_lines'],
                'code_lines' => (int) $row['raw_code_lines'],
                'completeness' => (string) $row['raw_loc_completeness'],
            ],
            'authored' => [
                'total_lines' => (int) $row['authored_total_lines'],
                'blank_lines' => (int) $row['authored_blank_lines'],
                'comment_lines' => (int) $row['authored_comment_lines'],
                'code_lines' => (int) $row['authored_code_lines'],
                'completeness' => (string) $row['authored_loc_completeness'],
            ],
            'entity_count' => (int) $row['entity_count'],
            'formatting_only_files' => (int) $row['formatting_only_files'],
            'semantic_change_files' => (int) $row['semantic_change_files'],
            'unknown_formatting_files' => (int) $row['unknown_formatting_files'],
        ];
    }

    /**
     * @param array<string,mixed> $options
     * @return list<array<string,mixed>>
     */
    private function filesPayload(string $commitId, array $options): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT cf.*, fa.language, fa.status, fa.total_lines, fa.blank_lines, fa.comment_lines, fa.code_lines, fa.loc_exactness, fa.generated_label
             FROM analysis_commit_file cf JOIN file_analysis fa ON fa.id = cf.file_analysis_id
             WHERE cf.analysis_commit_id = ? ORDER BY cf.path',
            [$commitId],
        );
        return array_map(static fn (array $row): array => [
            'path' => (string) $row['path'],
            'change_type' => (string) $row['change_type'],
            'reused' => (bool) $row['reused'],
            'language' => $row['language'] ?? null,
            'status' => (string) $row['status'],
            'loc' => [
                'total_lines' => $row['total_lines'] === null ? null : (int) $row['total_lines'],
                'blank_lines' => $row['blank_lines'] === null ? null : (int) $row['blank_lines'],
                'comment_lines' => $row['comment_lines'] === null ? null : (int) $row['comment_lines'],
                'code_lines' => $row['code_lines'] === null ? null : (int) $row['code_lines'],
                'exactness' => $row['loc_exactness'] ?? 'unknown',
            ],
            'generated_label' => (string) $row['generated_label'],
            'formatting_label' => (string) $row['formatting_label'],
            'formatting_basis' => $row['formatting_basis'] ?? null,
        ], $rows);
    }

    /**
     * @param array<string,mixed> $run
     * @return array<string,int>
     */
    private function runCounts(array $run): array
    {
        $keys = [
            'commits_discovered', 'commits_analyzed', 'commits_skipped',
            'files_total', 'files_analyzed', 'files_reused', 'files_unsupported', 'files_not_analyzable',
            'files_failed', 'files_generated', 'formatting_only_files', 'semantic_change_files', 'unknown_formatting_files', 'entity_count',
        ];
        $out = [];
        foreach ($keys as $key) {
            $out[$key] = (int) ($run[$key] ?? 0);
        }

        return $out;
    }

    /** @return array<string,mixed> */
    private function profileVersions(string $profileId): array
    {
        $row = $this->connection->fetchAssociative('SELECT * FROM analysis_profile WHERE id = ?', [$profileId]);
        if ($row === false) {
            return [];
        }
        $decoded = json_decode((string) $row['profile_payload'], true);

        return is_array($decoded) ? $decoded : [];
    }
}
