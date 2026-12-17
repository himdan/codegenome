<?php

declare(strict_types=1);

namespace App\Analysis\Domain\Value;

enum FormattingLabel: string
{
    case FormattingOnly = 'formatting_only';
    case SemanticChange = 'semantic_change';
    case NotApplicable = 'not_applicable';
    case Unknown = 'unknown';
}
