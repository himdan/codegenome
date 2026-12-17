<?php

declare(strict_types=1);

namespace App\Analysis\Application\DTO;

final readonly class ParserInput
{
    public function __construct(
        public string $path,
        public string $blobSha,
        public string $language,
        public string $grammar,
        public string $content,
        public ?string $parentContent = null,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'path' => $this->path,
            'blob_sha' => $this->blobSha,
            'language' => $this->language,
            'grammar' => $this->grammar,
            'content_b64' => base64_encode($this->content),
            'parent_content_b64' => $this->parentContent === null ? null : base64_encode($this->parentContent),
            'options' => ['record_embedded_unknown' => true],
        ];
    }
}
