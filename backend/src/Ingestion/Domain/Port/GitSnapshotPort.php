<?php

declare(strict_types=1);

namespace App\Ingestion\Domain\Port;

interface GitSnapshotPort
{
    /**
     * @return list<array{path:string, blob_sha:string, kind:string, size:int|null}>
     */
    public function listTree(string $sourceReference, string $commitSha): array;

    public function readBlob(string $sourceReference, string $blobSha): string;
}
