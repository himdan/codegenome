<?php

declare(strict_types=1);

namespace App\Analysis\Domain\Port;

use App\Analysis\Application\DTO\FileParseResult;
use App\Analysis\Application\DTO\ParserInput;

interface SourceParserPort
{
    /**
     * @return array{runtime_version:string,grammars:array<string,array<string,mixed>>}
     */
    public function probeProfile(): array;

    /**
     * @param list<ParserInput> $batch
     * @return list<FileParseResult>
     */
    public function parseBatch(array $batch): array;
}
