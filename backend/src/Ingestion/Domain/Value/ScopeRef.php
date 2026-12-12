<?php

declare(strict_types=1);

namespace App\Ingestion\Domain\Value;

final readonly class ScopeRef
{
    public function __construct(public string $value)
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            throw new \InvalidArgumentException('Scope ref must not be empty.');
        }
    }

    public static function defaultBranchHead(): self
    {
        return new self('default_branch_head');
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
