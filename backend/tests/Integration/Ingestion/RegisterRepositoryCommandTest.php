<?php

declare(strict_types=1);

namespace App\Tests\Integration\Ingestion;

use Symfony\Component\Console\Command\Command;

final class RegisterRepositoryCommandTest extends DatabaseTestCase
{
    public function testRegistersLocalRepository(): void
    {
        $tester = $this->commandTester('app:repository:register');

        $exitCode = $tester->execute(['--source' => '/srv/repos/alpha', '--name' => 'Alpha Repo']);

        self::assertSame(Command::SUCCESS, $exitCode);
        $result = json_decode($tester->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
        self::assertTrue($result['created']);
        self::assertSame('/srv/repos/alpha', $result['canonicalIdentity']);
        self::assertSame('local_path', $result['sourceKind']);

        $row = $this->fetchRepositoryByCanonicalIdentity('/srv/repos/alpha');
        self::assertSame($result['repositoryId'], $row['id']);
        self::assertSame('Alpha Repo', $row['display_name']);
        self::assertSame('active', $row['status']);
    }

    public function testRegisterIsIdempotentForSameSource(): void
    {
        $first = $this->commandTester('app:repository:register');
        $first->execute(['--source' => 'https://github.com/org/repo.git']);

        $second = $this->commandTester('app:repository:register');
        $exitCode = $second->execute(['--source' => 'https://github.com/org/repo.git/']);

        self::assertSame(Command::SUCCESS, $exitCode);
        $firstResult = json_decode($first->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
        $secondResult = json_decode($second->getDisplay(), true, flags: JSON_THROW_ON_ERROR);

        self::assertTrue($firstResult['created']);
        self::assertFalse($secondResult['created']);
        self::assertSame($firstResult['repositoryId'], $secondResult['repositoryId']);
        self::assertSame('https://github.com/org/repo', $secondResult['canonicalIdentity']);

        $count = (int) $this->connection->fetchOne('SELECT COUNT(*) FROM repository_registration');
        self::assertSame(1, $count);
    }

    public function testInvalidInputFailsWithoutPersisting(): void
    {
        $tester = $this->commandTester('app:repository:register');

        $exitCode = $tester->execute(['--source' => 'https://user:pass@github.com/org/repo.git']);

        self::assertSame(Command::INVALID, $exitCode);
        self::assertStringContainsString('Embedded credentials', $tester->getDisplay());
        self::assertSame(0, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM repository_registration'));
    }

    public function testMissingSourceIsRejected(): void
    {
        $tester = $this->commandTester('app:repository:register');

        $exitCode = $tester->execute([]);

        self::assertSame(Command::INVALID, $exitCode);
        self::assertStringContainsString('--source is required', $tester->getDisplay());
    }

    public function testExplicitAliasLinksLocalPathToExistingRepository(): void
    {
        $canonical = $this->commandTester('app:repository:register');
        $canonical->execute(['--source' => 'https://github.com/org/repo.git']);
        $canonicalResult = json_decode($canonical->getDisplay(), true, flags: JSON_THROW_ON_ERROR);

        $alias = $this->commandTester('app:repository:register');
        $exitCode = $alias->execute([
            '--source' => '/srv/repos/repo',
            '--alias-of' => $canonicalResult['repositoryId'],
        ]);

        self::assertSame(Command::SUCCESS, $exitCode);
        $aliasResult = json_decode($alias->getDisplay(), true, flags: JSON_THROW_ON_ERROR);
        self::assertFalse($aliasResult['created']);
        self::assertSame($canonicalResult['repositoryId'], $aliasResult['repositoryId']);

        $aliasRow = $this->connection->fetchAssociative(
            'SELECT * FROM repository_alias WHERE repository_id = :id',
            ['id' => $canonicalResult['repositoryId']]
        );
        self::assertNotFalse($aliasRow);
        self::assertSame('/srv/repos/repo', $aliasRow['normalized_alias_identity']);
    }
}
