<?php

declare(strict_types=1);

namespace App\Analysis\Domain\Service;

use App\Analysis\Domain\Value\FormattingLabel;

final class FormattingChangeClassifier
{
    /**
     * @return array{label:string,basis:?string,evidence:?string}
     */
    public function classify(?string $currentFingerprint, ?string $parentFingerprint): array
    {
        if ($currentFingerprint === null || $parentFingerprint === null) {
            return [
                'label' => FormattingLabel::Unknown->value,
                'basis' => 'unknown:missing_structural_fingerprint',
                'evidence' => null,
            ];
        }
        if ($currentFingerprint === $parentFingerprint) {
            return [
                'label' => FormattingLabel::FormattingOnly->value,
                'basis' => 'observed:structural_fingerprint_equal',
                'evidence' => json_encode(['current' => $currentFingerprint, 'parent' => $parentFingerprint], JSON_THROW_ON_ERROR),
            ];
        }

        return [
            'label' => FormattingLabel::SemanticChange->value,
            'basis' => 'observed:structural_fingerprint_changed',
            'evidence' => json_encode(['current' => $currentFingerprint, 'parent' => $parentFingerprint], JSON_THROW_ON_ERROR),
        ];
    }
}
