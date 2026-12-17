<?php

declare(strict_types=1);

namespace App\Tests\Integration\Analysis;

use App\Tests\Integration\Ingestion\FixtureGitRepositoryFactory;

/**
 * Disposable Git fixtures for analysis tests. Composes the Feature 1 fixture
 * factory so Git execution stays argv-only and deterministic.
 */
final class FixtureAnalysisRepositoryFactory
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

    public function commitFile(string $repository, string $path, string $content, string $message = 'fixture commit'): string
    {
        return $this->git->commitFile($repository, $path, $content, $message);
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
