<?php

declare(strict_types=1);

namespace App\Analysis\Domain\Value;

enum AnalysisEvidenceType: string
{
    case Observed = 'observed';
    case Inferred = 'inferred';
    case Probabilistic = 'probabilistic';
    case Unknown = 'unknown';
}
