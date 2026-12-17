<?php

declare(strict_types=1);

namespace App\Analysis\Domain\Service;

use App\Analysis\Domain\Value\GeneratedLabel;

final class GeneratedCodeDetector
{
    /** @param array<string,mixed> $rules */
    public function __construct(private readonly array $rules)
    {
    }

    /**
     * @return array{label:string,basis:?string,evidence:?string}
     */
    public function detect(string $path, string $content): array
    {
        $lowPath = strtolower($path);
        foreach ((array) ($this->rules['path_contains'] ?? []) as $needle) {
            if ($needle !== '' && str_contains($lowPath, strtolower((string) $needle))) {
                return [
                    'label' => GeneratedLabel::Vendored->value,
                    'basis' => 'inferred:path_rule',
                    'evidence' => json_encode(['rule' => 'path_contains', 'matched' => (string) $needle], JSON_THROW_ON_ERROR),
                ];
            }
        }
        foreach ((array) ($this->rules['path_suffixes'] ?? []) as $suffix) {
            if ($suffix !== '' && str_ends_with($lowPath, strtolower((string) $suffix))) {
                return [
                    'label' => GeneratedLabel::Generated->value,
                    'basis' => 'inferred:path_rule',
                    'evidence' => json_encode(['rule' => 'path_suffix', 'matched' => (string) $suffix], JSON_THROW_ON_ERROR),
                ];
            }
        }
        $scanLines = max(1, min(50, (int) ($this->rules['marker_scan_lines'] ?? 5)));
        $lines = preg_split('/\R/u', $content) ?: [];
        $head = implode("\n", array_slice($lines, 0, $scanLines));
        foreach ((array) ($this->rules['marker_patterns'] ?? []) as $pattern) {
            if ($pattern !== '' && stripos($head, (string) $pattern) !== false) {
                return [
                    'label' => GeneratedLabel::Generated->value,
                    'basis' => 'inferred:content_marker',
                    'evidence' => json_encode(['rule' => 'marker', 'matched' => (string) $pattern], JSON_THROW_ON_ERROR),
                ];
            }
        }

        return [
            'label' => GeneratedLabel::Authored->value,
            'basis' => 'unknown:no_marker_match',
            'evidence' => null,
        ];
    }
}
