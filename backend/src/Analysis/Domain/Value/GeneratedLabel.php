<?php

declare(strict_types=1);

namespace App\Analysis\Domain\Value;

enum GeneratedLabel: string
{
    case Authored = 'authored';
    case Generated = 'generated';
    case Vendored = 'vendored';
    case Minified = 'minified';
    case Unknown = 'unknown';
}
