<?php

declare(strict_types=1);

namespace App\Analysis\Domain\Value;

enum Completeness: string
{
    case Complete = 'complete';
    case Partial = 'partial';
    case Unknown = 'unknown';
}
