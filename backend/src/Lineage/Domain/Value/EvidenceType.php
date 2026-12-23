<?php

declare(strict_types=1);

namespace App\Lineage\Domain\Value;

enum EvidenceType: string
{
    case Observed = 'observed';
    case Inferred = 'inferred';
    case Probabilistic = 'probabilistic';
    case Unknown = 'unknown';
}
