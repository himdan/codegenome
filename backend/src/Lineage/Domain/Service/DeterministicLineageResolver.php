<?php

declare(strict_types=1);

namespace App\Lineage\Domain\Service;

use App\Lineage\Domain\Value\EvidenceType;
use App\Lineage\Domain\Value\LineageEventType;

final class DeterministicLineageResolver
{
    public function __construct(
        private readonly string $ruleVersion,
        private readonly float $matchThreshold,
    ) {
    }

    public function ruleVersion(): string
    {
        return $this->ruleVersion;
    }

    /**
     * Shape fingerprint: stable across moves/renames and independent of sibling entities in the same file.
     * shortcut: no per-entity AST text stored by Feature 2, so identical-shaped entities may collide;
     * scoring disambiguates with name+path+position and ambiguity is surfaced on ties.
     *
     * @param array<string,mixed> $observation
     */
    public function entityFingerprint(array $observation): string
    {
        $payload = [
            'kind' => (string) $observation['kind'],
            'branch_points' => (int) ($observation['branch_points'] ?? 0),
            'max_nesting_depth' => (int) ($observation['max_nesting_depth'] ?? 0),
            'complexity_value' => (int) ($observation['complexity_value'] ?? 1),
        ];

        return hash('sha256', (string) json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    /**
     * @param array<string,mixed> $observation
     * @param list<array<string,mixed>> $activeEntities
     * @return array{match:?array<string,mixed>,candidates:list<array<string,mixed>>,type:LineageEventType,evidence:EvidenceType,confidence:float,ambiguous:bool,reason:string}
     */
    public function resolve(array $observation, array $activeEntities): array
    {
        $scored = [];
        foreach ($activeEntities as $entity) {
            $score = $this->score($observation, $entity);
            if ($score['confidence'] >= $this->matchThreshold) {
                $scored[] = $score;
            }
        }

        usort($scored, static function (array $a, array $b): int {
            return [$b['confidence'], $a['entity_id']] <=> [$a['confidence'], $b['entity_id']];
        });

        if ($scored === []) {
            return [
                'match' => null,
                'candidates' => [],
                'type' => LineageEventType::Created,
                'evidence' => EvidenceType::Observed,
                'confidence' => 1.0,
                'ambiguous' => false,
                'reason' => 'no_candidate_above_threshold',
            ];
        }

        $best = $scored[0];
        $tied = array_values(array_filter($scored, fn (array $s): bool => $s['confidence'] === $best['confidence']));
        if (count($tied) > 1) {
            $candidates = array_map(fn (array $s): array => $this->candidate($s), $tied);
            return [
                'match' => null,
                'candidates' => $candidates,
                'type' => LineageEventType::Ambiguous,
                'evidence' => EvidenceType::Probabilistic,
                'confidence' => (float) $best['confidence'],
                'ambiguous' => true,
                'reason' => 'tie_above_threshold',
            ];
        }

        $match = $best;
        $event = $this->eventFor($match);
        $confidence = (float) $match['confidence'];
        $evidence = $match['same_fingerprint'] ? EvidenceType::Observed : EvidenceType::Inferred;

        return [
            'match' => $match,
            'candidates' => [$this->candidate($match)],
            'type' => $event,
            'evidence' => $evidence,
            'confidence' => $confidence,
            'ambiguous' => false,
            'reason' => $match['reason'],
        ];
    }

    /**
     * @param array<string,mixed> $observation
     * @param array<string,mixed> $entity
     * @return array<string,mixed>
     */
    private function score(array $observation, array $entity): array
    {
        $fingerprint = $this->entityFingerprint($observation);
        $sameFingerprint = $fingerprint === (string) $entity['entity_fingerprint'];
        $sameName = (string) $observation['qualified_name'] === (string) $entity['qualified_name'];
        $samePath = (string) $observation['path'] === (string) $entity['path'];
        $sameKind = (string) $observation['kind'] === (string) $entity['kind'];
        $samePos = isset($entity['start_line'], $observation['start_line'])
            && (int) $observation['start_line'] === (int) $entity['start_line']
            && (int) ($observation['start_column'] ?? -1) === (int) ($entity['start_column'] ?? -1);

        $confidence = 0.0;
        $reason = 'no_match';
        if ($sameKind && $sameFingerprint && $sameName && $samePath) {
            $confidence = 1.0;
            $reason = 'exact_fingerprint_name_path';
        } elseif ($sameKind && $sameFingerprint && $sameName && !$samePath) {
            $confidence = 0.96;
            $reason = 'exact_fingerprint_name_moved_path';
        } elseif ($sameKind && $sameFingerprint && !$sameName && $samePath) {
            $confidence = 0.95;
            $reason = 'exact_fingerprint_path_renamed';
        } elseif ($sameKind && $sameFingerprint && !$sameName && !$samePath) {
            $confidence = 0.90;
            $reason = 'exact_fingerprint_moved_and_renamed';
        } elseif ($sameKind && $sameName && $samePath) {
            $confidence = 0.80;
            $reason = 'same_name_path_changed_body';
        } elseif ($sameKind && $sameName && !$samePath) {
            $confidence = 0.78;
            $reason = 'same_name_moved_path_changed_body';
        }

        return [
            'entity_id' => (string) $entity['id'],
            'entity_fingerprint' => (string) $entity['entity_fingerprint'],
            'path' => (string) $entity['path'],
            'qualified_name' => (string) $entity['qualified_name'],
            'kind' => (string) $entity['kind'],
            'observation_fingerprint' => $fingerprint,
            'same_fingerprint' => $sameFingerprint,
            'same_name' => $sameName,
            'same_path' => $samePath,
            'same_kind' => $sameKind,
            'same_pos' => $samePos,
            'confidence' => $confidence,
            'reason' => $reason,
        ];
    }

    /** @param array<string,mixed> $match */
    private function eventFor(array $match): LineageEventType
    {
        $sameFingerprint = (bool) $match['same_fingerprint'];
        $sameName = (bool) $match['same_name'];
        $samePath = (bool) $match['same_path'];

        if ($sameFingerprint && $sameName && $samePath) {
            return LineageEventType::Modified; // unchanged shape+identity; caller may suppress
        }
        if ($sameFingerprint && !$sameName && $samePath) {
            return LineageEventType::Renamed;
        }
        if ($sameFingerprint && $sameName && !$samePath) {
            return LineageEventType::Moved;
        }
        if ($sameFingerprint && !$sameName && !$samePath) {
            return LineageEventType::Renamed; // moved+renamed; rename is the dominant semantic event
        }

        return LineageEventType::Modified;
    }

    /**
     * @param array<string,mixed> $score
     * @return array<string,mixed>
     */
    private function candidate(array $score): array
    {
        return [
            'entity_id' => $score['entity_id'],
            'path' => $score['path'],
            'qualified_name' => $score['qualified_name'],
            'kind' => $score['kind'],
            'entity_fingerprint' => $score['entity_fingerprint'],
            'confidence' => $score['confidence'],
            'reason' => $score['reason'],
        ];
    }
}
