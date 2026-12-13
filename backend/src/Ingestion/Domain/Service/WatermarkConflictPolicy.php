<?php

declare(strict_types=1);

namespace App\Ingestion\Domain\Service;

/**
 * Decides how a previous successful watermark relates to the current head.
 *
 * A watermark that is not an ancestor of the current default-branch head
 * means history was rewritten. v1 never reconciles this automatically.
 */
final class WatermarkConflictPolicy
{
    /**
     * @return array{conflict:bool, after_sha:?string}
     */
    public function evaluate(?string $watermarkSha, string $headSha, bool $watermarkIsAncestor): array
    {
        if ($watermarkSha === null || $watermarkSha === '') {
            return ['conflict' => false, 'after_sha' => null];
        }

        if ($watermarkSha === $headSha) {
            return ['conflict' => false, 'after_sha' => $watermarkSha];
        }

        if (!$watermarkIsAncestor) {
            return ['conflict' => true, 'after_sha' => null];
        }

        return ['conflict' => false, 'after_sha' => $watermarkSha];
    }
}
