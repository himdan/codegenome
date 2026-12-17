<?php

declare(strict_types=1);

namespace App\Analysis\Domain\Value;

enum AnalysisRunStatus: string
{
    case Queued = 'queued';
    case Running = 'running';
    case Succeeded = 'succeeded';
    case Partial = 'partial';
    case Failed = 'failed';
    case Canceled = 'canceled';

    public function isTerminal(): bool
    {
        return match ($this) {
            self::Succeeded, self::Partial, self::Failed, self::Canceled => true,
            self::Queued, self::Running => false,
        };
    }

    public function isComplete(): bool
    {
        return $this === self::Succeeded || $this === self::Partial;
    }
}
