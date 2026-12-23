<?php

declare(strict_types=1);

namespace App\Lineage\Application\Handler;

use App\Lineage\Domain\Port\LineageEvidencePort;
use App\Lineage\Domain\Port\LineageStorePort;

final class ShowLineageStatusHandler
{
    public function __construct(
        private readonly LineageEvidencePort $evidence,
        private readonly LineageStorePort $store,
        private readonly string $ruleVersion,
    ) {
    }

    /** @return array<string,mixed> */
    public function handle(string $repositoryReference, ?string $commitSha = null, ?string $entityId = null): array
    {
        $repo = $this->evidence->findRepository($repositoryReference);
        if ($repo === null) {
            return ['error' => ['category' => 'not_found', 'message' => 'Repository not found or not registered.']];
        }
        $repositoryId = (string) $repo['id'];
        $scopeRef = (string) ($repo['scope_ref'] ?? 'default_branch_head');
        $analysisWatermark = $this->store->findAnalysisWatermark($repositoryId, $scopeRef);
        $profileId = $analysisWatermark !== null ? (string) $analysisWatermark['profile_id'] : null;
        $lineageWatermark = $profileId !== null ? $this->store->findLineageWatermark($repositoryId, $profileId) : null;

        $events = [];
        if ($profileId !== null && $commitSha !== null) {
            $events = $this->store->listEventsForCommit($repositoryId, $profileId, $commitSha);
        } elseif ($profileId !== null && $entityId !== null) {
            $events = $this->store->listEventsForEntity($repositoryId, $profileId, $entityId);
        }

        $analysisHead = $analysisWatermark['last_analyzed_commit_sha'] ?? null;
        $lineageHead = $lineageWatermark['last_commit_sha'] ?? null;

        return [
            'repository_id' => $repositoryId,
            'canonical_identity' => $repo['canonical_identity'] ?? null,
            'profile_id' => $profileId,
            'rule_version' => $this->ruleVersion,
            'analysis_watermark_commit_sha' => $analysisHead,
            'lineage_watermark_commit_sha' => $lineageHead,
            'lineage_last_run_id' => $lineageWatermark['last_lineage_run_id'] ?? null,
            'pending' => $analysisHead !== null && $analysisHead !== $lineageHead,
            'events' => array_map([$this, 'normalizeEvent'], $events),
        ];
    }

    /**
     * @param array<string,mixed> $event
     * @return array<string,mixed>
     */
    private function normalizeEvent(array $event): array
    {
        $candidates = $event['candidates'] ?? null;
        if (is_string($candidates) && $candidates !== '') {
            $decoded = json_decode($candidates, true);
            $candidates = is_array($decoded) ? $decoded : $candidates;
        }

        return [
            'id' => $event['id'] ?? null,
            'commit_sha' => $event['commit_sha'] ?? null,
            'parent_commit_sha' => $event['parent_commit_sha'] ?? null,
            'event_type' => $event['event_type'] ?? null,
            'evidence_type' => $event['evidence_type'] ?? null,
            'confidence' => isset($event['confidence']) ? (float) $event['confidence'] : null,
            'rule_version' => $event['rule_version'] ?? null,
            'source_entity_id' => $event['source_entity_id'] ?? null,
            'target_entity_id' => $event['target_entity_id'] ?? null,
            'source_path' => $event['source_path'] ?? null,
            'target_path' => $event['target_path'] ?? null,
            'source_qualified_name' => $event['source_qualified_name'] ?? null,
            'target_qualified_name' => $event['target_qualified_name'] ?? null,
            'source_fingerprint' => $event['source_fingerprint'] ?? null,
            'target_fingerprint' => $event['target_fingerprint'] ?? null,
            'candidates' => $candidates,
        ];
    }
}
