<?php

declare(strict_types=1);

namespace App\Lineage\Infrastructure\Analysis;

use App\Lineage\Domain\Port\LineageEvidencePort;
use Doctrine\DBAL\Connection;

final class AnalysisEvidenceAdapter implements LineageEvidencePort
{
    public function __construct(private readonly Connection $connection)
    {
    }

    /** @return array<string,mixed>|null */
    public function findRepository(string $reference): ?array
    {
        $row = $this->connection->fetchAssociative(
            "SELECT r.id, r.canonical_identity, COALESCE(w.scope_ref, r.default_scope_ref, 'default_branch_head') AS scope_ref, w.last_analyzed_commit_sha
             FROM repository_registration r
             LEFT JOIN analysis_watermark w ON w.repository_id = r.id AND w.scope_ref = :scope
             WHERE r.id = :ref OR r.canonical_identity = :ref
             LIMIT 1",
            ['ref' => $reference, 'scope' => 'default_branch_head'],
        );

        return $row === false ? null : $row;
    }

    /** @return list<array<string,mixed>> */
    public function listAnalyzedCommits(string $repositoryId, string $profileId): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT ac.commit_sha, ac.parent_sha, ac.tree_fingerprint, ac.analysis_run_id,
                    ce.committed_at_utc
             FROM analysis_commit ac
             JOIN analysis_run ar ON ar.id = ac.analysis_run_id
             LEFT JOIN commit_evidence ce ON ce.repository_id = ac.repository_id AND ce.commit_sha = ac.commit_sha
             WHERE ac.repository_id = :repository_id AND ar.profile_id = :profile_id
             ORDER BY ar.created_at DESC, ar.id DESC',
            ['repository_id' => $repositoryId, 'profile_id' => $profileId],
        );

        /** @var list<array<string,mixed>> $rows */
        return $this->topoSortCommits($rows);
    }

    /**
     * Parent-before-child ordering; ties broken by committed_at_utc then sha for determinism.
     * @param list<array<string,mixed>> $rows
     * @return list<array<string,mixed>>
     */
    private function topoSortCommits(array $rows): array
    {
        $bySha = [];
        foreach ($rows as $row) {
            $sha = (string) $row['commit_sha'];
            if (isset($bySha[$sha])) {
                continue; // first row is the newest analysis run (rows arrive DESC)
            }
            $bySha[$sha] = $row;
        }
        $remaining = $bySha;
        $ordered = [];
        $seen = [];

        while ($remaining !== []) {
            $ready = [];
            foreach ($remaining as $sha => $row) {
                $parent = $row['parent_sha'] ?? null;
                if ($parent === null || $parent === '' || !isset($bySha[(string) $parent]) || isset($seen[(string) $parent])) {
                    $ready[$sha] = $row;
                }
            }
            if ($ready === []) {
                // cycle or broken chain: fall back to deterministic timestamp/sha order for the rest
                $rest = array_values($remaining);
                usort($rest, static fn (array $a, array $b): int => [$a['committed_at_utc'] ?? '', $a['commit_sha']] <=> [$b['committed_at_utc'] ?? '', $b['commit_sha']]);
                foreach ($rest as $row) {
                    $ordered[] = $row;
                }
                break;
            }
            uasort($ready, static fn (array $a, array $b): int => [$a['committed_at_utc'] ?? '', $a['commit_sha']] <=> [$b['committed_at_utc'] ?? '', $b['commit_sha']]);
            foreach ($ready as $sha => $row) {
                $ordered[] = $row;
                $seen[$sha] = true;
                unset($remaining[$sha]);
            }
        }

        return $ordered;
    }

    /** @return list<array<string,mixed>> */
    public function listEntityObservations(string $repositoryId, string $profileId, string $commitSha): array
    {
        $rows = $this->connection->fetchAllAssociative(
            "SELECT se.id AS structural_entity_id, se.kind, se.name, se.qualified_name,
                    se.start_line, se.start_column, se.end_line, se.end_column,
                    se.branch_points, se.max_nesting_depth, se.complexity_value,
                    fa.id AS file_analysis_id, fa.path, fa.blob_sha, fa.language,
                    fa.structural_fingerprint, fa.ast_fingerprint, fa.status AS file_status,
                    fa.generated_label, fa.entity_status,
                    acf.change_type, acf.parent_blob_sha, ac.commit_sha, ac.parent_sha
             FROM structural_entity se
             JOIN file_analysis fa ON fa.id = se.file_analysis_id
             JOIN analysis_commit_file acf ON acf.file_analysis_id = fa.id
             JOIN analysis_commit ac ON ac.id = acf.analysis_commit_id
             JOIN analysis_run ar ON ar.id = ac.analysis_run_id
             WHERE ac.repository_id = :repository_id
               AND ar.profile_id = :profile_id
               AND ac.commit_sha = :commit_sha
               AND ac.analysis_run_id = (
                   SELECT ac2.analysis_run_id FROM analysis_commit ac2
                   JOIN analysis_run ar2 ON ar2.id = ac2.analysis_run_id
                   WHERE ac2.repository_id = ac.repository_id AND ac2.commit_sha = ac.commit_sha AND ar2.profile_id = ar.profile_id
                   ORDER BY ar2.created_at DESC, ar2.id DESC LIMIT 1
               )
               AND fa.status = 'analyzed'
               AND fa.entity_status = 'extracted'
               AND se.kind IN ('function','method','class','interface','trait','enum')
             ORDER BY fa.path ASC, se.start_line ASC, se.start_column ASC, se.kind ASC, se.qualified_name ASC",
            ['repository_id' => $repositoryId, 'profile_id' => $profileId, 'commit_sha' => $commitSha],
        );

        /** @var list<array<string,mixed>> $rows */
        return $rows;
    }

    /** @return list<string> */
    public function listDeletedPaths(string $repositoryId, string $commitSha): array
    {
        $rows = $this->connection->fetchAllAssociative(
            "SELECT DISTINCT fce.old_path AS path
             FROM file_change_evidence fce
             WHERE fce.repository_id = :repository_id AND fce.commit_sha = :commit_sha
               AND fce.change_type IN ('deleted', 'D', 'renamed', 'R')
               AND fce.old_path IS NOT NULL",
            ['repository_id' => $repositoryId, 'commit_sha' => $commitSha],
        );

        $out = [];
        foreach ($rows as $row) {
            $out[] = (string) $row['path'];
        }

        return $out;
    }
}
