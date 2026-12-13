<?php

declare(strict_types=1);

namespace App\Ingestion\Infrastructure\Persistence;

use App\Ingestion\Application\DTO\CommitEvidenceDTO;

/**
 * Writes run-scoped raw Git evidence artifacts (FR-023, ADR-0005).
 *
 * The relational tables keep normalized evidence; this writer preserves the
 * raw commit/diff output needed for audit and replay without storing blobs in
 * PostgreSQL.
 */
final class RawEvidenceArtifactWriter
{
    public function __construct(private readonly string $runsDirectory)
    {
    }

    /**
     * @param list<array{commit: CommitEvidenceDTO, raw: array{commit: string, changes: string}}> $records
     */
    public function write(string $runId, array $records): string
    {
        if ($records === []) {
            return '';
        }

        $relative = $runId . '/git-raw-evidence.jsonl';
        $absolute = rtrim($this->runsDirectory, '/') . '/' . $relative;
        $directory = dirname($absolute);

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('Unable to create raw evidence directory.');
        }

        $handle = fopen($absolute, 'wb');
        if ($handle === false) {
            throw new \RuntimeException('Unable to open raw evidence artifact for writing.');
        }

        try {
            foreach ($records as $record) {
                $line = json_encode([
                    'commitSha' => $record['commit']->commitSha,
                    'rawCommit' => $record['raw']['commit'],
                    'rawChanges' => $record['raw']['changes'],
                ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
                fwrite($handle, $line . "\n");
            }
        } finally {
            fclose($handle);
        }

        return $relative;
    }
}
