<?php

declare(strict_types=1);

namespace App\Tests\Integration\Lineage;

use App\Tests\Integration\Ingestion\FixtureGitRepositoryFactory;

final class FixtureLineageRepositoryFactory
{
    private FixtureGitRepositoryFactory $git;

    public function __construct()
    {
        $this->git = new FixtureGitRepositoryFactory();
    }

    public function create(string $label): string
    {
        return $this->git->create($label);
    }

    /** @param array<string,string> $files path => content */
    public function commitSources(string $repository, array $files, string $message = 'add sources'): string
    {
        $sha = '';
        foreach ($files as $path => $content) {
            $sha = $this->git->commitFile($repository, $path, $content, $message);
        }

        return $sha;
    }

    /**
     * Commit multiple files in a single git commit.
     * @param array<string,string> $files
     */
    public function commitAll(string $repository, array $files, string $message = 'add sources'): string
    {
        foreach ($files as $path => $content) {
            $absolute = $repository . '/' . ltrim($path, '/');
            $dir = dirname($absolute);
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            file_put_contents($absolute, $content);
            $add = new \Symfony\Component\Process\Process(['git', '-C', $repository, 'add', '--', $path], null, ['GIT_TERMINAL_PROMPT' => '0', 'GIT_CONFIG_NOSYSTEM' => '1', 'LC_ALL' => 'C']);
            $add->mustRun();
        }
        $commit = new \Symfony\Component\Process\Process(['git', '-C', $repository, '-c', 'user.name=Fixture Author', '-c', 'user.email=fixture@example.com', 'commit', '-q', '-m', $message], null, ['GIT_TERMINAL_PROMPT' => '0', 'GIT_CONFIG_NOSYSTEM' => '1', 'LC_ALL' => 'C']);
        $commit->mustRun();

        return $this->git->headSha($repository);
    }

    public function commitFile(string $repository, string $path, string $content, string $message = 'fixture commit'): string
    {
        return $this->git->commitFile($repository, $path, $content, $message);
    }

    public function renameFile(string $repository, string $from, string $to, string $message = 'rename file'): string
    {
        return $this->git->renameFile($repository, $from, $to, $message);
    }

    public function deleteAndCommit(string $repository, string $path, string $message = 'delete file'): string
    {
        $process = new \Symfony\Component\Process\Process(['git', '-C', $repository, 'rm', '-q', '--', $path], null, ['GIT_TERMINAL_PROMPT' => '0', 'GIT_CONFIG_NOSYSTEM' => '1', 'LC_ALL' => 'C']);
        $process->mustRun();
        $commit = new \Symfony\Component\Process\Process(['git', '-C', $repository, '-c', 'user.name=Fixture Author', '-c', 'user.email=fixture@example.com', 'commit', '-q', '-m', $message], null, ['GIT_TERMINAL_PROMPT' => '0', 'GIT_CONFIG_NOSYSTEM' => '1', 'LC_ALL' => 'C']);
        $commit->mustRun();

        return $this->git->headSha($repository);
    }

    public function moveAndReplace(string $repository, string $from, string $to, string $newContent, string $message = 'move and change'): string
    {
        $absoluteTo = $repository . '/' . ltrim($to, '/');
        $dir = dirname($absoluteTo);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        file_put_contents($absoluteTo, $newContent);
        $rm = new \Symfony\Component\Process\Process(['git', '-C', $repository, 'rm', '-q', '--', $from], null, ['GIT_TERMINAL_PROMPT' => '0', 'GIT_CONFIG_NOSYSTEM' => '1', 'LC_ALL' => 'C']);
        $rm->mustRun();
        $add = new \Symfony\Component\Process\Process(['git', '-C', $repository, 'add', '--', $to], null, ['GIT_TERMINAL_PROMPT' => '0', 'GIT_CONFIG_NOSYSTEM' => '1', 'LC_ALL' => 'C']);
        $add->mustRun();
        $commit = new \Symfony\Component\Process\Process(['git', '-C', $repository, '-c', 'user.name=Fixture Author', '-c', 'user.email=fixture@example.com', 'commit', '-q', '-m', $message], null, ['GIT_TERMINAL_PROMPT' => '0', 'GIT_CONFIG_NOSYSTEM' => '1', 'LC_ALL' => 'C']);
        $commit->mustRun();

        return $this->git->headSha($repository);
    }

    public function getGit(): FixtureGitRepositoryFactory
    {
        return $this->git;
    }

    public function cleanup(): void
    {
        $this->git->cleanup();
    }
}
