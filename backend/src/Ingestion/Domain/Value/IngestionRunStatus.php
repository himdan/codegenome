<?php

declare(strict_types=1);

namespace App\Ingestion\Domain\Value;

enum IngestionRunStatus: string
{
    case QUEUED = 'queued';
    case RUNNING = 'running';
    case SUCCEEDED = 'succeeded';
    case FAILED = 'failed';
    case CANCELLED = 'cancelled';

    public function isTerminal(): bool
    {
        return match ($this) {
            self::SUCCEEDED, self::FAILED, self::CANCELLED => true,
            self::QUEUED, self::RUNNING => false,
        };
    }
}
