<?php

declare(strict_types=1);

namespace App\Tests\Integration\Ingestion;

use Symfony\Component\Console\Command\Command;

abstract class IngestionTestCase extends DatabaseTestCase
{
    protected FixtureGitRepositoryFactory $fixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fixtures = new FixtureGitRepositoryFactory();
    }

    protected function tearDown(): void
    {
        $this->fixtures->cleanup();
        parent::tearDown();
    }

    protected function registerRepository(string $source, ?string $name = null): string
    {
        $tester = $this->commandTester('app:repository:register');
        $arguments = ['--source' => $source];
        if ($name !== null) {
            $arguments['--name'] = $name;
        }
        self::assertSame(Command::SUCCESS, $tester->execute($arguments));

        return (string) $this->json($tester->getDisplay())['repositoryId'];
    }

    /**
     * @param array<string, string> $options
     * @return array<string, mixed>
     */
    protected function runIngestion(string $repository, array $options = []): array
    {
        $tester = $this->commandTester('app:ingestion:run');
        $result = $tester->execute(['--repository' => $repository] + $options);

        return ['exitCode' => $result] + $this->json($tester->getDisplay());
    }

    /**
     * @return array<string, mixed>
     */
    protected function json(string $output): array
    {
        /** @var array<string, mixed> $decoded */
        $decoded = json_decode($output, true, flags: JSON_THROW_ON_ERROR);

        return $decoded;
    }
}
