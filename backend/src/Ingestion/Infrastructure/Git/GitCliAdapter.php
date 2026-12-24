<?php

declare(strict_types=1);

namespace App\Ingestion\Infrastructure\Git;

use App\Ingestion\Application\DTO\CommitEvidenceDTO;
use App\Ingestion\Application\DTO\FileChangeEvidenceDTO;
use App\Ingestion\Domain\Exception\GitCommandFailed;
use App\Ingestion\Domain\Port\GitHistoryPort;
use App\Ingestion\Domain\Port\GitSnapshotPort;
use App\Ingestion\Domain\Service\SourceReferenceSanitizer;
use Symfony\Component\Process\Process;

/**
 * Git CLI adapter (ADR-0005).
 *
 * Commands are always executed as argv arrays (no shell interpolation).
 * Remote HTTPS repositories are mirrored into a local, run-time cache before
 * evidence traversal; credentials are never persisted or echoed.
 */
final class GitCliAdapter implements GitHistoryPort, GitSnapshotPort
{
    /** @var array<string, list<string>> */
    private array $prepared = [];

    public function __construct(
        private readonly GitOutputParser $parser,
        private readonly SourceReferenceSanitizer $sanitizer,
        private readonly string $cacheRoot,
        private readonly ?string $httpsToken = null,
        private readonly int $timeoutSeconds = 300,
    ) {
    }

    public function probeRepository(string $sourceReference): array
    {
        $base = $this->prepareRepository($sourceReference);

        $this->run($base, ['rev-parse', '--git-dir'], $sourceReference, true, 'probe');
        $head = $this->run($base, ['rev-parse', '--verify', 'HEAD'], $sourceReference, false);
        if ($head['exit_code'] !== 0) {
            $refs = $this->run($base, ['show-ref', '--quiet'], $sourceReference, false);
            if ($refs['exit_code'] === 1) {
                return ['default_branch' => null, 'head_sha' => null, 'is_empty' => true];
            }

            throw new GitCommandFailed(
                $this->safeFailure('Unable to read repository HEAD.', $head['error'] !== '' ? $head['error'] : $refs['error']),
                'probe',
                $head['exit_code']
            );
        }

        $headSha = trim($head['output']);
        $branch = $this->run($base, ['rev-parse', '--abbrev-ref', 'HEAD'], $sourceReference);
        $branchName = trim($branch['output']);

        return [
            'default_branch' => $branchName === '' || $branchName === 'HEAD' ? null : $branchName,
            'head_sha' => $headSha,
            'is_empty' => false,
        ];
    }

    public function listCommitShas(string $sourceReference, string $headSha, ?string $afterSha = null): array
    {
        $base = $this->prepareRepository($sourceReference);

        $args = ['rev-list', '--reverse', $headSha];
        if ($afterSha !== null && $afterSha !== '') {
            $args[] = '^' . $afterSha;
        }

        $result = $this->run($base, $args, $sourceReference);
        return $this->parser->parseRevList($result['output']);
    }

    public function readCommit(string $sourceReference, string $commitSha): array
    {
        $base = $this->prepareRepository($sourceReference);

        $format = '%H%x1f%P%x1f%an%x1f%ae%x1f%aI%x1f%cn%x1f%ce%x1f%cI%x1f%B';
        $commitResult = $this->run($base, ['show', '-s', '--format=' . $format, $commitSha], $sourceReference);
        $metadata = $this->parser->parseCommitShow($commitResult['output']);

        $diffArgs = $this->diffArguments($metadata['parent_shas'], $commitSha);
        $rawResult = $this->run($base, array_merge($diffArgs, ['--raw', '-z']), $sourceReference);
        $numstatResult = $this->run($base, array_merge($diffArgs, ['--numstat', '-z']), $sourceReference);

        $rawChanges = $this->parser->parseRawChanges($rawResult['output']);
        $numstat = $this->parser->parseNumstat($numstatResult['output']);

        $files = [];
        foreach ($rawChanges as $index => $change) {
            $stats = $numstat[$index] ?? null;
            $files[] = new FileChangeEvidenceDTO(
                commitSha: $commitSha,
                ordinal: $index + 1,
                changeType: $change['change_type'],
                oldPath: $change['old_path'],
                newPath: $change['new_path'],
                additions: $stats['additions'] ?? null,
                deletions: $stats['deletions'] ?? null,
                isBinary: $stats['is_binary'] ?? false,
                renameScore: $change['rename_score'],
                copyScore: $change['copy_score'],
                modeBefore: $change['old_mode'],
                modeAfter: $change['new_mode'],
            );
        }

        $commit = new CommitEvidenceDTO(
            commitSha: $metadata['commit_sha'],
            parentShas: $metadata['parent_shas'],
            authorName: $metadata['author_name'],
            authorEmail: $metadata['author_email'],
            authoredAtRaw: $metadata['authored_at_raw'],
            authoredAtUtc: $metadata['authored_at_utc'],
            committerName: $metadata['committer_name'],
            committerEmail: $metadata['committer_email'],
            committedAtRaw: $metadata['committed_at_raw'],
            committedAtUtc: $metadata['committed_at_utc'],
            message: $metadata['message'],
        );

        return [
            'commit' => $commit,
            'files' => $files,
            'raw' => ['commit' => $commitResult['output'], 'changes' => $rawResult['output'] . $numstatResult['output']],
        ];
    }

    public function isAncestor(string $sourceReference, string $ancestorSha, string $descendantSha): bool
    {
        $base = $this->prepareRepository($sourceReference);
        $result = $this->run($base, ['merge-base', '--is-ancestor', $ancestorSha, $descendantSha], $sourceReference, false);

        if ($result['exit_code'] === 0) {
            return true;
        }
        if ($result['exit_code'] === 1) {
            return false;
        }

        throw new GitCommandFailed('Unable to verify watermark ancestry.', 'ancestry', $result['exit_code']);
    }

    public function gitVersion(): string
    {
        $result = $this->run([], ['--version'], null);
        return trim($result['output']);
    }

    /**
     * @param list<string> $parentShas
     * @return list<string>
     */
    private function diffArguments(array $parentShas, string $commitSha): array
    {
        $args = ['diff-tree', '--no-commit-id', '-r', '-M', '-C', '--find-renames=50%'];

        if ($parentShas === []) {
            return array_merge($args, ['--root', $commitSha]);
        }

        // Merge commits are compared against their first parent to avoid
        // duplicating change evidence for each parent (FR-016).
        $args[] = $parentShas[0];
        $args[] = $commitSha;

        return $args;
    }

    /**
     * @return list<string>
     */

    /**
     * @return list<array{path:string, blob_sha:string, kind:string, size:int|null}>
     */
    public function listTree(string $sourceReference, string $commitSha): array
    {
        $base = $this->prepareRepository($sourceReference);
        $result = $this->run($base, ['ls-tree', '-r', '-l', '-z', $commitSha], $sourceReference, true, 'ls-tree');
        $entries = [];
        $chunks = $result['output'] === '' ? [] : explode("\0", $result['output']);
        foreach ($chunks as $chunk) {
            if ($chunk === '' || !preg_match('/^([0-7]{6}) ([a-z]+) ([0-9a-f]{40})\s+([^\t]*)\t(.*)$/s', $chunk, $m)) {
                continue;
            }
            $sizeRaw = trim($m[4]);
            $entries[] = [
                'path' => $m[5],
                'blob_sha' => $m[3],
                'kind' => $m[2],
                'size' => ($sizeRaw === '-' || $sizeRaw === '') ? null : (int) $sizeRaw,
            ];
        }
        usort($entries, static fn (array $a, array $b): int => $a['path'] <=> $b['path']);

        return $entries;
    }

    public function readBlob(string $sourceReference, string $blobSha): string
    {
        $base = $this->prepareRepository($sourceReference);
        $result = $this->run($base, ['cat-file', 'blob', $blobSha], $sourceReference, true, 'cat-file');

        return $result['output'];
    }

    /** @return list<string> */
    private function prepareRepository(string $sourceReference): array
    {
        if (!str_contains($sourceReference, '://')) {
            if (!is_dir($sourceReference)) {
                throw new GitCommandFailed('Repository path does not exist or is not a directory.', 'probe');
            }

            return $this->prepared[$sourceReference] = ['-C', $sourceReference];
        }

        $cacheDir = rtrim($this->cacheRoot, '/') . '/' . sha1($sourceReference);
        if (isset($this->prepared[$sourceReference]) && is_dir($cacheDir)) {
            return $this->prepared[$sourceReference];
        }

        if (!is_dir($cacheDir)) {
            if (!is_dir($this->cacheRoot) && !mkdir($this->cacheRoot, 0775, true) && !is_dir($this->cacheRoot)) {
                throw new GitCommandFailed('Unable to create Git cache directory.', 'clone');
            }

            $this->run($this->credentialArguments(), ['clone', '--bare', '--quiet', $sourceReference, $cacheDir], null, true, 'clone');
        } else {
            $fetchBase = array_merge($this->credentialArguments(), ['--git-dir=' . $cacheDir]);
            $this->run($fetchBase, ['fetch', '--quiet', '--prune', 'origin'], null, true, 'fetch');
        }

        return $this->prepared[$sourceReference] = ['--git-dir=' . $cacheDir];
    }

    /**
     * @return list<string>
     */
    private function credentialArguments(): array
    {
        if ($this->httpsToken === null || $this->httpsToken === '') {
            return [];
        }

        return ['-c', 'http.extraHeader=Authorization: Bearer ' . $this->httpsToken];
    }

    /**
     * @param list<string> $base
     * @param list<string> $arguments
     * @return array{exit_code:int, output:string, error:string}
     */
    private function run(
        array $base,
        array $arguments,
        ?string $sourceReference,
        bool $mustSucceed = true,
        ?string $operation = null,
    ): array {
        $command = array_merge(['git'], $base, $arguments);
        $process = new Process($command, null, [
            'GIT_TERMINAL_PROMPT' => '0',
            'GIT_CONFIG_NOSYSTEM' => '1',
            'LC_ALL' => 'C',
        ], null, $this->timeoutSeconds);

        try {
            $process->run();
        } catch (\Throwable $e) {
            throw new GitCommandFailed('Git command could not be executed.', $operation ?? 'run', null, $e);
        }

        $result = [
            'exit_code' => (int) $process->getExitCode(),
            'output' => $process->getOutput(),
            'error' => $process->getErrorOutput(),
        ];

        if ($mustSucceed && $result['exit_code'] !== 0) {
            throw new GitCommandFailed(
                $this->safeFailure('Git command failed.', $result['error']),
                $operation ?? 'run',
                $result['exit_code']
            );
        }

        return $result;
    }

    private function safeFailure(string $summary, string $detail): string
    {
        $firstLine = trim(strtok(trim($detail), "\n") ?: '');
        if ($firstLine === '') {
            return $summary;
        }

        $reference = $this->sanitizer->sanitize($firstLine);
        return $summary . ' ' . $reference;
    }
}
