<?php

declare(strict_types=1);

namespace App\Ingestion\Application\DTO;

final readonly class RepositoryStatusResult
{
    /**
     * @param array<string,mixed> $repository
     * @param array<string,mixed>|null $lastRun
     * @param array<string,mixed>|null $watermark
     */
    public function __construct(
        public array $repository,
        public ?array $lastRun,
        public ?array $watermark,
    ) {
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'repository' => $this->repository,
            'lastRun' => $this->lastRun,
            'watermark' => $this->watermark,
        ];
    }
}
