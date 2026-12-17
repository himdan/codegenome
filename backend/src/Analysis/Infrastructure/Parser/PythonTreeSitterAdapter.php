<?php

declare(strict_types=1);

namespace App\Analysis\Infrastructure\Parser;

use App\Analysis\Application\DTO\FileParseResult;
use App\Analysis\Application\DTO\ParserInput;
use App\Analysis\Domain\Port\SourceParserPort;
use App\Ingestion\Domain\Service\SourceReferenceSanitizer;
use Symfony\Component\Process\Process;

final class PythonTreeSitterAdapter implements SourceParserPort
{
    public function __construct(
        private readonly string $parserBinary,
        private readonly string $parserModule,
        private readonly string $profilePath,
        private readonly string $projectDir,
        private readonly int $timeoutSeconds = 120,
        private readonly SourceReferenceSanitizer $sanitizer = new SourceReferenceSanitizer(),
    ) {
    }

    /** @return array{runtime_version:string,grammars:array<string,array<string,mixed>>} */
    public function probeProfile(): array
    {
        $output = $this->runProcess(['profile', '--profile', $this->profilePath], null, 30);
        $decoded = json_decode(trim($output), true);
        if (!is_array($decoded)
            || !isset($decoded['runtime_version'])
            || !is_string($decoded['runtime_version'])
            || !isset($decoded['grammars'])
            || !is_array($decoded['grammars'])
        ) {
            throw new \RuntimeException('Parser profile probe returned invalid JSON.');
        }

        return ['runtime_version' => $decoded['runtime_version'], 'grammars' => $decoded['grammars']];
    }

    /**
     * @param list<ParserInput> $batch
     * @return list<FileParseResult>
     */
    public function parseBatch(array $batch): array
    {
        if ($batch === []) {
            return [];
        }
        $lines = [];
        foreach ($batch as $input) {
            $lines[] = json_encode($input->toArray(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }
        $output = $this->runProcess(['analyze', '--profile', $this->profilePath], implode("\n", $lines) . "\n", $this->timeoutSeconds);
        $results = [];
        foreach (explode("\n", $output) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $row = json_decode($line, true);
            if (!is_array($row)) {
                continue;
            }
            $results[] = FileParseResult::fromArray($row);
        }

        return $results;
    }

    /**
     * @param list<string> $arguments
     */
    private function runProcess(array $arguments, ?string $input, int $timeout): string
    {
        $command = array_merge([$this->parserBinary, '-m', $this->parserModule], $arguments);
        $process = new Process($command, $this->projectDir, null, $input, $timeout);
        $process->run();
        if (!$process->isSuccessful()) {
            $sanitized = $this->sanitizer->sanitize($process->getErrorOutput());
            if (strlen($sanitized) > 500) {
                $sanitized = substr($sanitized, 0, 500);
            }
            throw new \RuntimeException('Parser process failed: ' . ($sanitized !== '' ? $sanitized : 'no diagnostics'));
        }

        return $process->getOutput();
    }
}
