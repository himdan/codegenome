<?php

declare(strict_types=1);

namespace App\Analysis\Application\Handler;

use App\Analysis\Domain\Port\AnalysisStorePort;
use App\Analysis\Domain\Port\ReanalysisJobPort;
use App\Analysis\Domain\Port\RepositoryEvidencePort;
use App\Analysis\Domain\Port\SourceParserPort;
use App\Analysis\Domain\Service\AnalysisProfileFingerprint;

final class ScheduleReanalysisHandler
{
    public function __construct(
        private readonly RepositoryEvidencePort $evidence,
        private readonly AnalysisStorePort $store,
        private readonly SourceParserPort $parser,
        private readonly AnalysisProfileFingerprint $fingerprinter,
        private readonly ReanalysisJobPort $jobs,
        private readonly string $actor,
    ) {
    }

    /** @return array<string,mixed> */
    public function handle(\DateTimeImmutable $now): array
    {
        $analysisProfile = $this->fingerprinter->build($this->parser->probeProfile());
        $profile = $this->store->upsertProfile($analysisProfile, $now);
        $profileId = (string) $profile['id'];
        $fingerprint = (string) $analysisProfile['fingerprint'];

        $scanned = 0;
        $enqueued = 0;
        $alreadyPending = 0;
        foreach ($this->evidence->listActiveRepositories() as $repository) {
            $repositoryId = $repository['id'];
            $scopeRef = $repository['scope_ref'];
            $scanned++;
            $watermark = $this->store->findWatermark($repositoryId, $scopeRef);
            if ($watermark === null || (string) $watermark['profile_id'] === $profileId) {
                continue;
            }
            $result = $this->jobs->enqueue($repositoryId, $scopeRef, $profileId, $fingerprint, $this->actor, $now);
            if ($result['created']) {
                $enqueued++;
            } else {
                $alreadyPending++;
            }
        }

        return [
            'profile_id' => $profileId,
            'profile_fingerprint' => $fingerprint,
            'repositories_scanned' => $scanned,
            'jobs_enqueued' => $enqueued,
            'jobs_already_pending' => $alreadyPending,
        ];
    }
}
