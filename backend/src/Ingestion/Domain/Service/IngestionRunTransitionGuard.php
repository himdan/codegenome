<?php

declare(strict_types=1);

namespace App\Ingestion\Domain\Service;

use App\Ingestion\Domain\Value\IngestionRunStatus;

final class IngestionRunTransitionGuard
{
    public function assertCanTransition(IngestionRunStatus $from, IngestionRunStatus $to): void
    {
        $allowed = match ($from) {
            IngestionRunStatus::QUEUED => [IngestionRunStatus::RUNNING, IngestionRunStatus::CANCELLED],
            IngestionRunStatus::RUNNING => [IngestionRunStatus::SUCCEEDED, IngestionRunStatus::FAILED, IngestionRunStatus::CANCELLED],
            IngestionRunStatus::SUCCEEDED, IngestionRunStatus::FAILED, IngestionRunStatus::CANCELLED => [],
        };

        if (!in_array($to, $allowed, true)) {
            throw new \DomainException(sprintf('Invalid ingestion run transition: %s -> %s', $from->value, $to->value));
        }
    }
}
