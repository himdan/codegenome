<?php

declare(strict_types=1);

namespace App\Tests\Integration\Analysis;

use App\Kernel;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

abstract class AnalysisTestCase extends TestCase
{
    protected Connection $connection;
    protected FixtureAnalysisRepositoryFactory $fixtures;

    private ?Kernel $kernel = null;

    protected function setUp(): void
    {
        $this->kernel = new Kernel('test', true);
        $this->kernel->boot();

        $container = $this->kernel->getContainer();
        /** @var Connection $connection */
        $connection = $container->get('doctrine.dbal.default_connection');
        $this->connection = $connection;

        $this->connection->executeStatement(
            'TRUNCATE TABLE analysis_reanalysis_job, analysis_commit_file, structural_entity, file_analysis, analysis_commit, analysis_run, analysis_watermark, analysis_profile,
                file_change_evidence, commit_evidence, ingestion_watermark, ingestion_conflict_resolution, ingestion_run,
                repository_alias, repository_registration CASCADE'
        );

        $this->fixtures = new FixtureAnalysisRepositoryFactory();
    }

    protected function tearDown(): void
    {
        $this->fixtures->cleanup();
        $this->kernel?->shutdown();
        $this->kernel = null;
    }

    protected function commandTester(string $name): CommandTester
    {
        $application = new Application($this->requireKernel());
        $application->setAutoExit(false);

        return new CommandTester($application->find($name));
    }

    protected function registerAndIngest(string $path, string $name = 'Analysis Fixture'): string
    {
        $register = $this->commandTester('app:repository:register');
        $register->execute(['--source' => $path, '--name' => $name]);
        $repositoryId = (string) $this->json($register->getDisplay())['repositoryId'];

        $ingest = $this->commandTester('app:ingestion:run');
        $ingest->execute(['--repository' => $repositoryId]);
        self::assertSame('succeeded', $this->json($ingest->getDisplay())['status']);

        return $repositoryId;
    }

    /**
     * @param array<string,mixed> $options
     * @return array<string,mixed>
     */
    protected function analyze(string $repositoryId, array $options = []): array
    {
        $tester = $this->commandTester('app:analysis:run');
        $tester->execute(['--repository' => $repositoryId] + $options);

        return $this->json($tester->getDisplay());
    }

    /** @return array<string,mixed> */
    protected function scheduleReanalysis(): array
    {
        $tester = $this->commandTester('app:analysis:schedule-reanalysis');
        $tester->execute(['--once' => true]);

        return $this->json($tester->getDisplay());
    }

    /**
     * @param array<string,mixed> $options
     * @return array<string,mixed>
     */
    protected function workReanalysis(array $options = []): array
    {
        $tester = $this->commandTester('app:analysis:worker');
        $tester->execute(['--once' => true] + $options);

        return $this->json($tester->getDisplay());
    }

    /**
     * @param array<string,mixed> $options
     * @return array<string,mixed>
     */
    protected function analysisStatus(string $repositoryId, array $options = []): array
    {
        $tester = $this->commandTester('app:analysis:status');
        $tester->execute(['--repository' => $repositoryId] + $options);

        return $this->json($tester->getDisplay());
    }

    /** @return array<string,mixed> */
    protected function json(string $output): array
    {
        /** @var array<string,mixed> $decoded */
        $decoded = json_decode($output, true, flags: JSON_THROW_ON_ERROR);

        return $decoded;
    }

    private function requireKernel(): Kernel
    {
        if ($this->kernel === null) {
            throw new \LogicException('Kernel is not booted.');
        }

        return $this->kernel;
    }
}
