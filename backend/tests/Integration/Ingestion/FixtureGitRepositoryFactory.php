<?php

declare(strict_types=1);

namespace App\Tests\Integration\Ingestion;

use Symfony\Component\Process\Process;

/**
 * Builds disposable local Git repositories used as deterministic ingestion
 * fixtures. All Git execution goes through argv arrays.
 */
final class FixtureGitRepositoryFactory
{
    /** @var list<string> */
    private array $created = [];

    public function create(string $label): string
    {
        $directory = sys_get_temp_dir() . '/codegenome-fixture-' . $label . '-' . bin2hex(random_bytes(4));
        if (!mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('Unable to create fixture directory: ' . $directory);
        }

        $this->git($directory, ['init', '-q', '-b', 'main']);
        $this->created[] = $directory;

        return $directory;
    }

    public function commitFile(
        string $repository,
        string $path,
        string $content,
        string $message = 'fixture commit',
        string $authorName = 'Fixture Author',
        string $authorEmail = 'fixture@example.com',
    ): string {
        $absolute = $repository . '/' . ltrim($path, '/');
        $directory = dirname($absolute);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('Unable to create fixture path: ' . $directory);
        }

        file_put_contents($absolute, $content);
        $this->git($repository, ['add', '--', $path]);
        $this->git($repository, [
            '-c', 'user.name=' . $authorName,
            '-c', 'user.email=' . $authorEmail,
            'commit', '-q', '-m', $message,
        ]);

        return $this->headSha($repository);
    }

    public function renameFile(string $repository, string $from, string $to, string $message = 'rename file'): string
    {
        $this->git($repository, ['mv', $from, $to]);
        $this->git($repository, [
            '-c', 'user.name=Fixture Author',
            '-c', 'user.email=fixture@example.com',
            'commit', '-q', '-m', $message,
        ]);

        return $this->headSha($repository);
    }

    public function mergeBranch(string $repository, string $branch, string $message = 'merge branch'): string
    {
        $this->git($repository, ['checkout', '-q', '-b', $branch]);
        $this->commitFile($repository, $branch . '.txt', "branch content\n", 'branch commit');
        $this->git($repository, ['checkout', '-q', 'main']);
        $this->git($repository, [
            '-c', 'user.name=Fixture Author',
            '-c', 'user.email=fixture@example.com',
            'merge', '-q', '--no-ff', '-m', $message, $branch,
        ]);

        return $this->headSha($repository);
    }

    public function headSha(string $repository): string
    {
        return trim($this->git($repository, ['rev-parse', 'HEAD']));
    }

    /**
     * Simulates a force-push/rebase by dropping the current head commit and
     * creating a different commit on top of its parent.
     */
    public function rewriteHead(string $repository): string
    {
        $this->git($repository, ['reset', '-q', '--hard', 'HEAD~1']);

        return $this->commitFile($repository, 'rewritten.txt', "rewritten history\n", 'rewritten commit');
    }


    public function remove(string $repository): void
    {
        $this->removeDirectory($repository);
        $this->created = array_values(array_filter($this->created, static fn (string $dir): bool => $dir !== $repository));
    }

    public function cleanup(): void
    {
        foreach ($this->created as $directory) {
            $this->removeDirectory($directory);
        }
        $this->created = [];
    }

    /**
     * @param list<string> $arguments
     */
    private function git(string $repository, array $arguments): string
    {
        $process = new Process(array_merge(['git', '-C', $repository], $arguments), null, [
            'GIT_TERMINAL_PROMPT' => '0',
            'GIT_CONFIG_NOSYSTEM' => '1',
            'LC_ALL' => 'C',
        ]);
        $process->mustRun();

        return $process->getOutput();
    }

    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $item) {
            if ($item->isDir()) {
                rmdir($item->getPathname());
            } else {
                unlink($item->getPathname());
            }
        }

        rmdir($directory);
    }
}
