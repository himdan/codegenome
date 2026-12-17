<?php

declare(strict_types=1);

namespace App\Analysis\Infrastructure\Persistence;

use App\Ingestion\Domain\Service\SourceReferenceSanitizer;

final class ParserArtifactWriter
{
    public function __construct(
        private readonly string $runsDirectory,
        private readonly SourceReferenceSanitizer $sanitizer = new SourceReferenceSanitizer(),
    ) {
    }

    /** @param list<array<string,mixed>> $rows */
    public function write(string $runId, array $rows): ?string
    {
        if (!is_dir($this->runsDirectory) && !mkdir($this->runsDirectory, 0775, true) && !is_dir($this->runsDirectory)) {
            return null;
        }
        $safeRunId = preg_replace('/[^A-Za-z0-9_-]/', '_', $runId) ?? 'run';
        $path = $this->runsDirectory . '/' . $safeRunId . '-parser.jsonl';
        $handle = fopen($path, 'wb');
        if ($handle === false) {
            return null;
        }
        foreach ($rows as $row) {
            $encoded = json_encode($row, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            fwrite($handle, $this->sanitizer->sanitize($encoded) . "\n");
        }
        fclose($handle);

        return $path;
    }
}
