<?php

declare(strict_types=1);

namespace App\Ingestion\Domain\Exception;

final class RepositoryConflictState extends \DomainException
{
    public function __construct(string $message)
    {
        parent::__construct($message);
    }
}
