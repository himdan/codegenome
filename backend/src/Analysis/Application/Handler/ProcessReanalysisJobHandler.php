<?php

declare(strict_types=1);

namespace App\Analysis\Application\Handler;

use App\Analysis\Domain\Port\ReanalysisJobPort;

final class ProcessReanalysisJobHandler
{
    public function __construct(
        private readonly ReanalysisJobPort $jobs,
        private readonly AnalyzeRepositoryHandler $analysis,
        private readonly int $maxAttempts,
        private readonly int $backoffSeconds,
        private readonly string $actor,
    ) {
    }

    /** @return array<string,mixed> */
    public function handle(int $limit, \DateTimeImmutable $now): array
    {
        $claimed = $this->jobs->claim($limit, $now);
        $succeeded = 0;
        $failed = 0;
        $deadLettered = 0;
        $results = [];

        foreach ($claimed as $job) {
            $jobId = (string) $job['id'];
            $result = $this->analysis->handle(
                (string) $job['repository_id'],
                (string) $job['scope_ref'],
                null,
                'full',
                true,
                ['trigger_type' => 'scheduled', 'execution_mode' => 'asynchronous', 'actor' => $this->actor],
            );
            $finishedAt = new \DateTimeImmutable();
            if ($result->status !== 'failed') {
                $this->jobs->complete($jobId, $result->runId, $result->status, $finishedAt);
                $succeeded++;
                $results[] = ['job_id' => $jobId, 'run_id' => $result->runId, 'status' => $result->status];
                continue;
            }

            $error = $result->error?->toArray() ?? [];
            $category = (string) ($error['category'] ?? 'internal');
            $message = (string) ($error['message'] ?? 'Re-analysis failed.');
            $this->jobs->fail($jobId, (int) $job['attempts'], $category, $message, $this->maxAttempts, $this->backoffSeconds, $finishedAt);
            $failed++;
            if ((int) $job['attempts'] >= $this->maxAttempts) {
                $deadLettered++;
            }
            $results[] = ['job_id' => $jobId, 'status' => 'failed', 'error_category' => $category];
        }

        return [
            'jobs_claimed' => count($claimed),
            'jobs_processed' => count($claimed),
            'jobs_succeeded' => $succeeded,
            'jobs_failed' => $failed,
            'jobs_dead_lettered' => $deadLettered,
            'results' => $results,
        ];
    }
}
