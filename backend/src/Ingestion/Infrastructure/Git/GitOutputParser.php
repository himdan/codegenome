<?php

declare(strict_types=1);

namespace App\Ingestion\Infrastructure\Git;

/**
 * Parses deterministic Git CLI output into normalized arrays.
 *
 * All parsing is side-effect free so it can be unit-tested without a
 * repository or a Git binary.
 */
final class GitOutputParser
{
    /**
     * Parse `git rev-list` output (one SHA per line).
     *
     * @return list<string>
     */
    public function parseRevList(string $output): array
    {
        $lines = preg_split('/\R/', trim($output)) ?: [];

        return array_values(array_filter(array_map('trim', $lines), static fn (string $line): bool => $line !== ''));
    }

    /**
     * Parse `git show -s --format=<fields>` output produced with the
     * unit/record separators used by GitCliAdapter.
     *
     * @return array{commit_sha:string,parent_shas:list<string>,author_name:string,author_email:?string,authored_at_raw:string,authored_at_utc:?\DateTimeImmutable,committer_name:string,committer_email:?string,committed_at_raw:string,committed_at_utc:?\DateTimeImmutable,message:string}
     */
    public function parseCommitShow(string $output): array
    {
        $fields = explode("\x1f", rtrim($output, "\r\n"), 9);
        if (count($fields) < 8) {
            throw new \UnexpectedValueException('Unexpected Git commit metadata output.');
        }

        $parents = trim($fields[1]);
        $message = $fields[8] ?? '';

        return [
            'commit_sha' => trim($fields[0]),
            'parent_shas' => $parents === '' ? [] : array_values(array_filter(explode(' ', $parents), static fn (string $sha): bool => $sha !== '')),
            'author_name' => $fields[2],
            'author_email' => $this->nullable($fields[3]),
            'authored_at_raw' => $fields[4],
            'authored_at_utc' => $this->parseDate($fields[4]),
            'committer_name' => $fields[5],
            'committer_email' => $this->nullable($fields[6]),
            'committed_at_raw' => $fields[7],
            'committed_at_utc' => $this->parseDate($fields[7]),
            'message' => rtrim($message, "\r\n"),
        ];
    }

    /**
     * Parse `git diff-tree --raw -z` output.
     *
     * @return list<array{status:string,old_mode:?string,new_mode:?string,old_path:?string,new_path:?string,change_type:string,rename_score:?int,copy_score:?int}>
     */
    public function parseRawChanges(string $output): array
    {
        $tokens = explode("\0", $output);
        $changes = [];
        $count = count($tokens);
        $index = 0;

        while ($index < $count) {
            $token = $tokens[$index];
            if (!str_starts_with($token, ':')) {
                $index++;
                continue;
            }

            $header = preg_split('/\s+/', trim($token)) ?: [];
            if (count($header) < 5) {
                throw new \UnexpectedValueException('Unexpected Git raw diff header.');
            }

            $oldMode = ltrim($header[0], ':');
            $newMode = $header[1];
            /** @var string $status */
            $status = $header[4];
            $changeType = strtoupper(substr($status, 0, 1));
            $score = strlen($status) > 1 ? (int) substr($status, 1) : null;

            $index++;
            $firstPath = $tokens[$index] ?? null;
            $index++;

            $oldPath = null;
            $newPath = null;
            if ($changeType === 'R' || $changeType === 'C') {
                $secondPath = $tokens[$index] ?? null;
                $index++;
                $oldPath = $firstPath;
                $newPath = $secondPath;
            } elseif ($changeType === 'A') {
                $newPath = $firstPath;
            } elseif ($changeType === 'D') {
                $oldPath = $firstPath;
            } else {
                $oldPath = $firstPath;
                $newPath = $firstPath;
            }

            $changes[] = [
                'status' => $status,
                'old_mode' => $oldMode !== '' ? $oldMode : null,
                'new_mode' => $newMode !== '' ? $newMode : null,
                'old_path' => $this->nullable($oldPath),
                'new_path' => $this->nullable($newPath),
                'change_type' => $changeType,
                'rename_score' => $changeType === 'R' ? $score : null,
                'copy_score' => $changeType === 'C' ? $score : null,
            ];
        }

        return $changes;
    }

    /**
     * Parse `git diff-tree --numstat -z` output.
     *
     * @return list<array{additions:?int,deletions:?int,is_binary:bool,old_path:?string,new_path:?string}>
     */
    public function parseNumstat(string $output): array
    {
        $tokens = explode("\0", $output);
        $entries = [];
        $count = count($tokens);
        $index = 0;

        while ($index < $count) {
            $token = $tokens[$index];
            if (trim($token) === '') {
                $index++;
                continue;
            }

            $parts = explode("\t", $token);
            if (count($parts) < 3) {
                $index++;
                continue;
            }

            $additionsRaw = $parts[0];
            $deletionsRaw = $parts[1];
            $path = $parts[2];
            $isBinary = $additionsRaw === '-' || $deletionsRaw === '-';

            $oldPath = null;
            $newPath = null;
            if ($path === '') {
                $oldPath = $tokens[$index + 1] ?? null;
                $newPath = $tokens[$index + 2] ?? null;
                $index += 3;
            } else {
                $oldPath = rtrim($path, "\r\n");
                $newPath = $oldPath;
                $index++;
            }

            $entries[] = [
                'additions' => $isBinary ? null : (int) $additionsRaw,
                'deletions' => $isBinary ? null : (int) $deletionsRaw,
                'is_binary' => $isBinary,
                'old_path' => $this->nullable($oldPath),
                'new_path' => $this->nullable($newPath),
            ];
        }

        return $entries;
    }

    private function nullable(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = rtrim($value, "\r\n");
        return $trimmed === '' ? null : $trimmed;
    }

    private function parseDate(string $raw): ?\DateTimeImmutable
    {
        if (trim($raw) === '') {
            return null;
        }

        try {
            return new \DateTimeImmutable($raw);
        } catch (\Exception) {
            return null;
        }
    }
}
