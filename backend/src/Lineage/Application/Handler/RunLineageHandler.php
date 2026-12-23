<?php

declare(strict_types=1);

namespace App\Lineage\Application\Handler;

use App\Lineage\Domain\Port\LineageEvidencePort;
use App\Lineage\Domain\Port\LineageStorePort;
use App\Lineage\Domain\Service\DeterministicLineageResolver;
use App\Lineage\Domain\Value\EvidenceType;
use App\Lineage\Domain\Value\LineageEventType;

final class RunLineageHandler
{
    public function __construct(
        private readonly LineageEvidencePort $evidence,
        private readonly LineageStorePort $store,
        private readonly DeterministicLineageResolver $resolver,
        private readonly string $ruleVersion,
    ) {
    }

    /** @return array<string,mixed> */
    public function handle(string $repositoryReference): array
    {
        $repo = $this->evidence->findRepository($repositoryReference);
        if ($repo === null) {
            return ['error' => ['category' => 'not_found', 'message' => 'Repository not found or not registered.']];
        }

        $repositoryId = (string) $repo['id'];
        $scopeRef = (string) ($repo['scope_ref'] ?? 'default_branch_head');
        $analysisWatermark = $this->store->findAnalysisWatermark($repositoryId, $scopeRef);
        if ($analysisWatermark === null) {
            return ['error' => ['category' => 'precondition', 'message' => 'No analysis watermark for repository; run analysis first.']];
        }

        $profileId = (string) $analysisWatermark['profile_id'];
        $commits = $this->evidence->listAnalyzedCommits($repositoryId, $profileId);
        if ($commits === []) {
            return ['error' => ['category' => 'precondition', 'message' => 'No analyzed commits available for lineage.']];
        }

        $lineageWatermark = $this->store->findLineageWatermark($repositoryId, $profileId);
        $startIndex = 0;
        if ($lineageWatermark !== null) {
            $watermarkSha = (string) $lineageWatermark['last_commit_sha'];
            foreach ($commits as $index => $commit) {
                if ((string) $commit['commit_sha'] === $watermarkSha) {
                    $startIndex = $index + 1;
                    break;
                }
            }
        }

        if ($startIndex >= count($commits)) {
            return [
                'repository_id' => $repositoryId,
                'profile_id' => $profileId,
                'rule_version' => $this->ruleVersion,
                'status' => 'noop',
                'commits_scanned' => 0,
                'events_created' => 0,
                'ambiguous_events' => 0,
                'unlinked_events' => 0,
            ];
        }

        $fromSha = (string) $commits[$startIndex]['commit_sha'];
        $toSha = (string) $commits[count($commits) - 1]['commit_sha'];
        $runId = $this->runId($repositoryId, $profileId, $fromSha, $toSha);
        $now = new \DateTimeImmutable();
        $this->store->createRun([
            'id' => $runId,
            'repository_id' => $repositoryId,
            'profile_id' => $profileId,
            'rule_version' => $this->ruleVersion,
            'status' => 'running',
            'from_commit_sha' => $fromSha,
            'to_commit_sha' => $toSha,
        ], $now);

        try {
            $result = $this->store->transactional(function () use ($repositoryId, $profileId, $commits, $startIndex, $runId, $lineageWatermark): array {
                $commitsScanned = 0;
                $entitiesSeen = 0;
                $eventsCreated = 0;
                $ambiguousEvents = 0;
                $unlinkedEvents = 0;
                $active = [];
                $lastCommitSha = null;

                if ($lineageWatermark !== null) {
                    foreach ($this->store->listActiveEntities($repositoryId, $profileId, (string) $lineageWatermark['last_commit_sha']) as $entity) {
                        $active[(string) $entity['id']] = $entity;
                    }
                }

                for ($i = $startIndex, $n = count($commits); $i < $n; $i++) {
                    $commit = $commits[$i];
                    $commitSha = (string) $commit['commit_sha'];
                    $parentSha = isset($commit['parent_sha']) ? (string) $commit['parent_sha'] : null;
                    $commitTime = $this->commitTime($commit);
                    $eventOrdinal = 0;
                    $observations = $this->evidence->listEntityObservations($repositoryId, $profileId, $commitSha);
                    $entitiesSeen += count($observations);

                    $changedPaths = [];
                    foreach ($observations as $o) {
                        $changedPaths[(string) $o['path']] = true;
                    }
                    foreach ($this->evidence->listDeletedPaths($repositoryId, $profileId, $commitSha) as $p) {
                        $changedPaths[$p] = true;
                    }

                    $unmatched = [];
                    foreach ($active as $id => $entity) {
                        if (isset($changedPaths[(string) $entity['path']])) {
                            $unmatched[$id] = $entity;
                        }
                    }

                    $activeBeforeCommit = $active;
                    $isFirstEver = $lineageWatermark === null && $i === $startIndex && $activeBeforeCommit === [];
                    $consumedSourceIds = [];
                    $createdObservations = [];
                    $structuralPlan = $this->planStructuralEvents($observations, $unmatched);

                    foreach ($observations as $observationIndex => $observation) {
                        $fingerprint = $this->resolver->entityFingerprint($observation);
                        $nowInner = $commitTime;

                        if (isset($structuralPlan[$observationIndex])) {
                            $plan = $structuralPlan[$observationIndex];
                            $targetEntityId = $this->entityId($repositoryId, $profileId, $commitSha, $observation);
                            $this->store->insertEntity([
                                'id' => $targetEntityId, 'repository_id' => $repositoryId, 'profile_id' => $profileId,
                                'kind' => (string) $observation['kind'], 'first_seen_commit_sha' => $commitSha, 'last_seen_commit_sha' => $commitSha,
                                'path' => (string) $observation['path'], 'qualified_name' => (string) $observation['qualified_name'],
                                'entity_fingerprint' => $fingerprint, 'created_at' => $nowInner->format('Y-m-d H:i:sP'), 'updated_at' => $nowInner->format('Y-m-d H:i:sP'),
                            ]);
                            $active[$targetEntityId] = ['id' => $targetEntityId, 'kind' => (string) $observation['kind'], 'path' => (string) $observation['path'], 'qualified_name' => (string) $observation['qualified_name'], 'entity_fingerprint' => $fingerprint, 'last_seen_commit_sha' => $commitSha];
                            foreach ($plan['sources'] as $source) {
                                $sourceId = (string) $source['id'];
                                $consumedSourceIds[$sourceId] = true;
                                unset($unmatched[$sourceId]);
                                $this->store->insertEvent($this->eventRowWithSource($this->eventId($repositoryId, $profileId, $commitSha, $eventOrdinal++), $runId, $repositoryId, $profileId, $commitSha, $parentSha, $plan['type'], EvidenceType::Inferred, $plan['confidence'], $this->resolver->ruleVersion(), $source, $targetEntityId, $observation, $fingerprint, $plan['candidates'], $nowInner));
                                $eventsCreated++;
                            }
                            continue;
                        }

                        $copySource = $this->findCopySource($observation, $fingerprint, $activeBeforeCommit, $unmatched);
                        if ($copySource !== null) {
                            $entityId = $this->entityId($repositoryId, $profileId, $commitSha, $observation);
                            $this->store->insertEntity([
                                'id' => $entityId, 'repository_id' => $repositoryId, 'profile_id' => $profileId,
                                'kind' => (string) $observation['kind'], 'first_seen_commit_sha' => $commitSha, 'last_seen_commit_sha' => $commitSha,
                                'path' => (string) $observation['path'], 'qualified_name' => (string) $observation['qualified_name'],
                                'entity_fingerprint' => $fingerprint, 'created_at' => $nowInner->format('Y-m-d H:i:sP'), 'updated_at' => $nowInner->format('Y-m-d H:i:sP'),
                            ]);
                            $active[$entityId] = ['id' => $entityId, 'kind' => (string) $observation['kind'], 'path' => (string) $observation['path'], 'qualified_name' => (string) $observation['qualified_name'], 'entity_fingerprint' => $fingerprint, 'last_seen_commit_sha' => $commitSha];
                            $this->store->insertEvent($this->eventRowWithSource($this->eventId($repositoryId, $profileId, $commitSha, $eventOrdinal++), $runId, $repositoryId, $profileId, $commitSha, $parentSha, LineageEventType::Copied, EvidenceType::Observed, 1.0, $this->resolver->ruleVersion(), $copySource, $entityId, $observation, $fingerprint, [$this->candidateFromEntity($copySource)], $nowInner));
                            $eventsCreated++;
                            continue;
                        }

                        $resolution = $this->resolver->resolve($observation, array_values($unmatched));

                        if ($resolution['ambiguous']) {
                            $targetEntityId = $this->entityId($repositoryId, $profileId, $commitSha, $observation);
                            $this->store->insertEntity([
                                'id' => $targetEntityId, 'repository_id' => $repositoryId, 'profile_id' => $profileId,
                                'kind' => (string) $observation['kind'], 'first_seen_commit_sha' => $commitSha, 'last_seen_commit_sha' => $commitSha,
                                'path' => (string) $observation['path'], 'qualified_name' => (string) $observation['qualified_name'],
                                'entity_fingerprint' => $fingerprint, 'created_at' => $nowInner->format('Y-m-d H:i:sP'), 'updated_at' => $nowInner->format('Y-m-d H:i:sP'),
                            ]);
                            $active[$targetEntityId] = ['id' => $targetEntityId, 'kind' => (string) $observation['kind'], 'path' => (string) $observation['path'], 'qualified_name' => (string) $observation['qualified_name'], 'entity_fingerprint' => $fingerprint, 'last_seen_commit_sha' => $commitSha];
                            $this->store->insertEvent($this->eventRow($this->eventId($repositoryId, $profileId, $commitSha, $eventOrdinal++), $runId, $repositoryId, $profileId, $commitSha, $parentSha, LineageEventType::Ambiguous, EvidenceType::Probabilistic, (float) $resolution['confidence'], $this->resolver->ruleVersion(), null, $targetEntityId, $observation, $fingerprint, $resolution['candidates'], $nowInner));
                            $eventsCreated++;
                            $ambiguousEvents++;
                            continue;
                        }

                        if ($resolution['match'] === null) {
                            $entityId = $this->entityId($repositoryId, $profileId, $commitSha, $observation);
                            $this->store->insertEntity([
                                'id' => $entityId, 'repository_id' => $repositoryId, 'profile_id' => $profileId,
                                'kind' => (string) $observation['kind'], 'first_seen_commit_sha' => $commitSha, 'last_seen_commit_sha' => $commitSha,
                                'path' => (string) $observation['path'], 'qualified_name' => (string) $observation['qualified_name'],
                                'entity_fingerprint' => $fingerprint, 'created_at' => $nowInner->format('Y-m-d H:i:sP'), 'updated_at' => $nowInner->format('Y-m-d H:i:sP'),
                            ]);
                            $active[$entityId] = ['id' => $entityId, 'kind' => (string) $observation['kind'], 'path' => (string) $observation['path'], 'qualified_name' => (string) $observation['qualified_name'], 'entity_fingerprint' => $fingerprint, 'last_seen_commit_sha' => $commitSha];
                            $createdObservations[] = ['observation' => $observation, 'fingerprint' => $fingerprint, 'entity_id' => $entityId];
                            continue;
                        }

                        $match = $resolution['match'];
                        $entityId = (string) $match['entity_id'];
                        unset($unmatched[$entityId]);
                        $this->store->advanceEntity($entityId, $commitSha, (string) $observation['path'], (string) $observation['qualified_name'], $fingerprint, $nowInner);
                        $active[$entityId] = ['id' => $entityId, 'kind' => (string) $observation['kind'], 'path' => (string) $observation['path'], 'qualified_name' => (string) $observation['qualified_name'], 'entity_fingerprint' => $fingerprint, 'last_seen_commit_sha' => $commitSha];
                        $source = ['id' => $entityId, 'path' => $match['path'], 'qualified_name' => $match['qualified_name'], 'entity_fingerprint' => $match['entity_fingerprint'], 'kind' => $match['kind']];
                        $this->store->insertEvent($this->eventRowWithSource($this->eventId($repositoryId, $profileId, $commitSha, $eventOrdinal++), $runId, $repositoryId, $profileId, $commitSha, $parentSha, $resolution['type'], $resolution['evidence'], (float) $resolution['confidence'], $this->resolver->ruleVersion(), $source, $entityId, $observation, $fingerprint, $resolution['candidates'], $nowInner));
                        $eventsCreated++;
                    }

                    $eventsCreated += $this->resolveStructuralEvents($createdObservations, array_values($unmatched), $runId, $repositoryId, $profileId, $commitSha, $parentSha, $isFirstEver, $commitTime, $eventOrdinal);

                    foreach ($unmatched as $entityId => $entity) {
                        unset($active[$entityId]);
                        if (isset($consumedSourceIds[$entityId])) {
                            continue;
                        }
                        $nowInner = $commitTime;
                        $this->store->insertEvent([
                            'id' => $this->eventId($repositoryId, $profileId, $commitSha, $eventOrdinal++),
                            'lineage_run_id' => $runId,
                            'repository_id' => $repositoryId,
                            'profile_id' => $profileId,
                            'commit_sha' => $commitSha,
                            'parent_commit_sha' => $parentSha,
                            'event_type' => LineageEventType::Deleted->value,
                            'evidence_type' => EvidenceType::Observed->value,
                            'confidence' => '1.000',
                            'rule_version' => $this->resolver->ruleVersion(),
                            'source_entity_id' => $entityId,
                            'target_entity_id' => null,
                            'source_path' => (string) $entity['path'],
                            'target_path' => null,
                            'source_qualified_name' => (string) $entity['qualified_name'],
                            'target_qualified_name' => null,
                            'source_fingerprint' => (string) $entity['entity_fingerprint'],
                            'target_fingerprint' => null,
                            'candidates' => null,
                            'created_at' => $nowInner->format('Y-m-d H:i:sP'),
                        ]);
                        $eventsCreated++;
                    }

                    $lastCommitSha = $commitSha;
                    $commitsScanned++;
                }

                if ($lastCommitSha !== null) {
                    $this->store->upsertWatermark($repositoryId, $profileId, $lastCommitSha, $runId, $commitTime);
                }

                return [
                    'commits_scanned' => $commitsScanned,
                    'entities_seen' => $entitiesSeen,
                    'events_created' => $eventsCreated,
                    'ambiguous_events' => $ambiguousEvents,
                    'unlinked_events' => $unlinkedEvents,
                    'last_commit_sha' => $lastCommitSha,
                ];
            });
        } catch (\Throwable $e) {
            $this->store->finishRun($runId, 'failed', [
                'error_category' => 'runtime',
                'safe_error_message' => 'Lineage run failed.',
            ], new \DateTimeImmutable());
            throw $e;
        }

        $this->store->finishRun($runId, 'complete', [
            'from_commit_sha' => (string) $commits[$startIndex]['commit_sha'],
            'to_commit_sha' => (string) $commits[count($commits) - 1]['commit_sha'],
            'commits_scanned' => $result['commits_scanned'],
            'entities_seen' => $result['entities_seen'],
            'events_created' => $result['events_created'],
            'ambiguous_events' => $result['ambiguous_events'],
            'unlinked_events' => $result['unlinked_events'],
        ], new \DateTimeImmutable());

        return [
            'run_id' => $runId,
            'repository_id' => $repositoryId,
            'profile_id' => $profileId,
            'rule_version' => $this->ruleVersion,
            'status' => 'complete',
            'from_commit_sha' => (string) $commits[$startIndex]['commit_sha'],
            'to_commit_sha' => (string) $commits[count($commits) - 1]['commit_sha'],
            'commits_scanned' => $result['commits_scanned'],
            'entities_seen' => $result['entities_seen'],
            'events_created' => $result['events_created'],
            'ambiguous_events' => $result['ambiguous_events'],
            'unlinked_events' => $result['unlinked_events'],
        ];
    }

    /**
     * @param array<string,mixed> $observation
     * @param array<string,array<string,mixed>> $active
     * @param array<string,array<string,mixed>> $unmatched disappearing entities eligible for move/rename
     * @return array<string,mixed>|null
     */
    private function findCopySource(array $observation, string $fingerprint, array $active, array $unmatched): ?array
    {
        foreach ($active as $entityId => $entity) {
            if (isset($unmatched[$entityId])) {
                continue; // let resolver handle move/rename/ambiguity
            }
            if ((string) $entity['kind'] !== (string) $observation['kind']) {
                continue;
            }
            if ((string) $entity['entity_fingerprint'] !== $fingerprint) {
                continue;
            }
            if ((string) $entity['path'] === (string) $observation['path']) {
                continue;
            }
            return $entity;
        }

        return null;
    }

    /**
     * Group same-path+kind observations and disappearing entities into split/merge plans before greedy 1:1 matching.
     * @param list<array<string,mixed>> $observations
     * @param array<string,array<string,mixed>> $unmatched
     * @return array<int,array{type:LineageEventType,sources:list<array<string,mixed>>,candidates:list<array<string,mixed>>,confidence:float}>
     */
    private function planStructuralEvents(array $observations, array $unmatched): array
    {
        $byPathKind = [];
        foreach ($unmatched as $source) {
            $key = (string) $source['kind'] . '|' . (string) $source['path'];
            $byPathKind[$key][] = $source;
        }

        $byTargetPathKind = [];
        foreach ($observations as $index => $observation) {
            $key = (string) $observation['kind'] . '|' . (string) $observation['path'];
            $sources = $byPathKind[$key] ?? [];
            if ($this->exactIdentityInSources($observation, $sources)) {
                continue; // an unchanged entity at the same identity is not a split/merge
            }
            $byTargetPathKind[$key][] = $index;
        }

        $plan = [];
        foreach ($byTargetPathKind as $key => $indexes) {
            $sources = $byPathKind[$key] ?? [];
            $samePathChanged = (count($sources) === 1 && count($indexes) >= 2)
                || (count($sources) >= 2 && count($indexes) === 1);
            if (!$samePathChanged) {
                continue;
            }

            $type = count($sources) === 1 ? LineageEventType::Split : LineageEventType::Merged;
            $candidates = array_map(fn (array $s): array => $this->candidateFromEntity($s), $sources);
            foreach ($indexes as $index) {
                $plan[$index] = [
                    'type' => $type,
                    'sources' => $sources,
                    'candidates' => $candidates,
                    'confidence' => 0.70,
                ];
            }
        }

        return $plan;
    }

    /**
     * @param list<array{observation:array<string,mixed>,fingerprint:string,entity_id:string}> $created
     * @param list<array<string,mixed>> $unmatched
     */
    private function resolveStructuralEvents(array $created, array $unmatched, string $runId, string $repositoryId, string $profileId, string $commitSha, ?string $parentSha, bool $isFirstEver, \DateTimeImmutable $commitTime, int &$eventOrdinal): int
    {
        $events = 0;
        $byPathKind = [];
        foreach ($unmatched as $source) {
            $key = (string) $source['kind'] . '|' . (string) $source['path'];
            $byPathKind[$key][] = $source;
        }

        foreach ($created as $item) {
            $key = (string) $item['observation']['kind'] . '|' . (string) $item['observation']['path'];
            $sources = $byPathKind[$key] ?? [];
            if (count($sources) === 1) {
                $source = $sources[0];
                $this->store->insertEvent($this->eventRowWithSource($this->eventId($repositoryId, $profileId, $commitSha, $eventOrdinal++), $runId, $repositoryId, $profileId, $commitSha, $parentSha, LineageEventType::Extracted, EvidenceType::Inferred, 0.75, $this->resolver->ruleVersion(), $source, (string) $item['entity_id'], $item['observation'], (string) $item['fingerprint'], [$this->candidateFromEntity($source)], $commitTime));
                $events++;
                continue;
            }

            $sameKindUnmatched = array_values(array_filter(
                $unmatched,
                static fn (array $s): bool => (string) $s['kind'] === (string) $item['observation']['kind'],
            ));
            $type = ($isFirstEver || $sameKindUnmatched === []) ? LineageEventType::Created : LineageEventType::Unlinked;
            $evidence = ($isFirstEver || $sameKindUnmatched === []) ? EvidenceType::Observed : EvidenceType::Unknown;
            $confidence = ($isFirstEver || $sameKindUnmatched === []) ? 1.0 : 0.0;
            $this->store->insertEvent($this->eventRow($this->eventId($repositoryId, $profileId, $commitSha, $eventOrdinal++), $runId, $repositoryId, $profileId, $commitSha, $parentSha, $type, $evidence, $confidence, $this->resolver->ruleVersion(), null, (string) $item['entity_id'], $item['observation'], (string) $item['fingerprint'], null, $commitTime));
            $events++;
        }

        return $events;
    }

    /**
     * @param array<string,mixed> $observation
     * @param list<array<string,mixed>> $sources
     */
    private function exactIdentityInSources(array $observation, array $sources): bool
    {
        $fingerprint = $this->resolver->entityFingerprint($observation);
        foreach ($sources as $source) {
            if ((string) $source['kind'] === (string) $observation['kind']
                && (string) $source['path'] === (string) $observation['path']
                && (string) $source['qualified_name'] === (string) $observation['qualified_name']
                && (string) $source['entity_fingerprint'] === $fingerprint) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string,mixed> $entity
     * @return array{entity_id:string,path:string,qualified_name:string,kind:string,entity_fingerprint:string,confidence:float,reason:string}
     */
    private function candidateFromEntity(array $entity): array
    {
        return [
            'entity_id' => (string) $entity['id'],
            'path' => (string) $entity['path'],
            'qualified_name' => (string) $entity['qualified_name'],
            'kind' => (string) ($entity['kind'] ?? ''),
            'entity_fingerprint' => (string) $entity['entity_fingerprint'],
            'confidence' => 1.0,
            'reason' => 'structural_source',
        ];
    }

    /**
     * @param array<string,mixed> $observation
     * @param list<array<string,mixed>>|null $candidates
     * @return array<string,mixed>
     */
    private function eventRow(
        string $id,
        string $runId,
        string $repositoryId,
        string $profileId,
        string $commitSha,
        ?string $parentSha,
        LineageEventType $type,
        EvidenceType $evidence,
        float $confidence,
        string $ruleVersion,
        ?string $sourceEntityId,
        string $targetEntityId,
        array $observation,
        string $fingerprint,
        ?array $candidates,
        \DateTimeImmutable $now,
    ): array {
        return [
            'id' => $id,
            'lineage_run_id' => $runId,
            'repository_id' => $repositoryId,
            'profile_id' => $profileId,
            'commit_sha' => $commitSha,
            'parent_commit_sha' => $parentSha,
            'event_type' => $type->value,
            'evidence_type' => $evidence->value,
            'confidence' => number_format($confidence, 3, '.', ''),
            'rule_version' => $ruleVersion,
            'source_entity_id' => $sourceEntityId,
            'target_entity_id' => $targetEntityId,
            'source_path' => null,
            'target_path' => (string) $observation['path'],
            'source_qualified_name' => null,
            'target_qualified_name' => (string) $observation['qualified_name'],
            'source_fingerprint' => null,
            'target_fingerprint' => $fingerprint,
            'candidates' => $candidates !== null ? json_encode($candidates, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null,
            'created_at' => $now->format('Y-m-d H:i:sP'),
        ];
    }

    /**
     * @param array<string,mixed> $source
     * @param array<string,mixed> $observation
     * @param list<array<string,mixed>>|null $candidates
     * @return array<string,mixed>
     */
    private function eventRowWithSource(
        string $id,
        string $runId,
        string $repositoryId,
        string $profileId,
        string $commitSha,
        ?string $parentSha,
        LineageEventType $type,
        EvidenceType $evidence,
        float $confidence,
        string $ruleVersion,
        array $source,
        string $targetEntityId,
        array $observation,
        string $fingerprint,
        ?array $candidates,
        \DateTimeImmutable $now,
    ): array {
        $row = $this->eventRow($id, $runId, $repositoryId, $profileId, $commitSha, $parentSha, $type, $evidence, $confidence, $ruleVersion, (string) $source['id'], $targetEntityId, $observation, $fingerprint, $candidates, $now);
        $row['source_path'] = (string) $source['path'];
        $row['source_qualified_name'] = (string) $source['qualified_name'];
        $row['source_fingerprint'] = (string) $source['entity_fingerprint'];

        return $row;
    }

    /**
     * @param array<string,mixed> $observation
     */
    private function entityId(string $repositoryId, string $profileId, string $commitSha, array $observation): string
    {
        return $this->id(
            'lent',
            $repositoryId,
            $profileId,
            $commitSha,
            (string) $observation['path'],
            (string) $observation['qualified_name'],
            (string) $observation['kind'],
            (string) ($observation['start_line'] ?? ''),
            (string) ($observation['start_column'] ?? ''),
        );
    }

    private function eventId(string $repositoryId, string $profileId, string $commitSha, int $ordinal): string
    {
        return $this->id('le', $repositoryId, $profileId, $commitSha, str_pad((string) $ordinal, 6, '0', STR_PAD_LEFT));
    }

    private function runId(string $repositoryId, string $profileId, string $fromSha, string $toSha): string
    {
        for ($attempt = 0; $attempt < 100; $attempt++) {
            $candidate = $this->id('lr', $repositoryId, $profileId, $this->ruleVersion, $fromSha, $toSha, (string) $attempt);
            if ($this->store->findRunById($candidate) === null) {
                return $candidate;
            }
        }

        throw new \RuntimeException('Unable to allocate a lineage run id.');
    }

    private function id(string $prefix, string ...$parts): string
    {
        return $prefix . '_' . substr(hash('sha256', implode("\0", $parts)), 0, 24);
    }

    /** @param array<string,mixed> $commit */
    private function commitTime(array $commit): \DateTimeImmutable
    {
        $raw = (string) ($commit['committed_at_utc'] ?? '');
        if ($raw !== '') {
            try {
                return new \DateTimeImmutable($raw);
            } catch (\Exception) {
                // fall through to a fixed deterministic timestamp
            }
        }

        return new \DateTimeImmutable('@0');
    }
}
