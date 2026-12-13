<?php

declare(strict_types=1);

namespace App\Tests\Integration\Ingestion;

use App\Kernel;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

abstract class DatabaseTestCase extends TestCase
{
    protected Connection $connection;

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
            'TRUNCATE TABLE ingestion_conflict_resolution, file_change_evidence, commit_evidence, ingestion_watermark, ingestion_run, repository_alias, repository_registration CASCADE'
        );
    }

    protected function tearDown(): void
    {
        $this->kernel?->shutdown();
        $this->kernel = null;
    }

    protected function commandTester(string $name): CommandTester
    {
        $application = new Application($this->requireKernel());
        $application->setAutoExit(false);

        return new CommandTester($application->find($name));
    }

    /**
     * @return array<string, mixed>
     */
    protected function fetchRepositoryByCanonicalIdentity(string $canonicalIdentity): array
    {
        $row = $this->connection->fetchAssociative(
            'SELECT * FROM repository_registration WHERE canonical_identity = :id',
            ['id' => $canonicalIdentity]
        );

        self::assertNotFalse($row, 'Expected repository row for ' . $canonicalIdentity);

        return $row;
    }

    private function requireKernel(): Kernel
    {
        if ($this->kernel === null) {
            throw new \LogicException('Kernel is not booted.');
        }

        return $this->kernel;
    }
}
