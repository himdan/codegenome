<?php

declare(strict_types=1);

namespace App\Ingestion\Domain\Exception;

final class GitCommandFailed extends \RuntimeException
{
    public function __construct(
        string $safeMessage,
        public readonly string $operation,
        public readonly ?int $exitCode = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($safeMessage, 0, $previous);
    }
}
