<?php

declare(strict_types=1);

namespace App\Analysis\Domain\Value;

enum LocExactness: string
{
    case Exact = 'exact';
    case Approximate = 'approximate';
    case Unknown = 'unknown';
}
