<?php

declare(strict_types=1);

namespace App\Ingestion\Application\DTO;

final readonly class SafeIngestionError
{
    /**
     * @param array<string, scalar|array<scalar>|null> $details
     */
    public function __construct(
        public string $category,
        public string $message,
        public array $details = [],
    ) {
    }

    /**
     * @return array{category:string,message:string,details:array<string, scalar|array<scalar>|null>}
     */
    public function toArray(): array
    {
        return [
            'category' => $this->category,
            'message' => $this->message,
            'details' => $this->details,
        ];
    }
}
