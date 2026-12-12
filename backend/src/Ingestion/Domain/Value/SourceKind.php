<?php

declare(strict_types=1);

namespace App\Ingestion\Domain\Value;

enum SourceKind: string
{
    case LOCAL_PATH = 'local_path';
    case HTTPS_REMOTE = 'https_remote';
}
