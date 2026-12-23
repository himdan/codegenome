<?php

declare(strict_types=1);

namespace App\Lineage\Domain\Value;

enum LineageEventType: string
{
    case Created = 'created';
    case Modified = 'modified';
    case Moved = 'moved';
    case Renamed = 'renamed';
    case Extracted = 'extracted';
    case Split = 'split';
    case Merged = 'merged';
    case Copied = 'copied';
    case Deleted = 'deleted';
    case Unlinked = 'unlinked';
    case Ambiguous = 'ambiguous';
}
