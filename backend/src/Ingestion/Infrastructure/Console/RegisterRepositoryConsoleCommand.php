<?php

declare(strict_types=1);

namespace App\Ingestion\Infrastructure\Console;

use App\Ingestion\Application\Command\RegisterRepositoryCommand;
use App\Ingestion\Application\Handler\RegisterRepositoryHandler;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:repository:register', description: 'Register a Git repository for ingestion (local path or HTTPS URL).')]
final class RegisterRepositoryConsoleCommand extends Command
{
    public function __construct(private readonly RegisterRepositoryHandler $handler)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('source', null, InputOption::VALUE_REQUIRED, 'Local filesystem path or HTTPS remote URL')
            ->addOption('name', null, InputOption::VALUE_REQUIRED, 'Human-readable repository name')
            ->addOption('alias-of', null, InputOption::VALUE_REQUIRED, 'Existing repository ID to link this source as alias (explicit only)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $source = (string) $input->getOption('source');
        $name = $input->getOption('name');
        $aliasOf = $input->getOption('alias-of');

        if (trim($source) === '') {
            $output->writeln('<error>--source is required.</error>');
            return Command::INVALID;
        }

        try {
            $result = ($this->handler)(new RegisterRepositoryCommand(
                sourceReference: $source,
                name: is_string($name) ? $name : null,
                aliasOfRepositoryId: is_string($aliasOf) ? $aliasOf : null,
            ));
            $output->writeln(json_encode($result->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
            return Command::SUCCESS;
        } catch (\InvalidArgumentException $e) {
            $output->writeln('<error>Validation error: ' . $e->getMessage() . '</error>');
            return Command::INVALID;
        } catch (\DomainException $e) {
            $output->writeln('<error>Conflict: ' . $e->getMessage() . '</error>');
            return Command::FAILURE;
        } catch (\Throwable $e) {
            $output->writeln('<error>Internal error: ' . $e->getMessage() . '</error>');
            return Command::FAILURE;
        }
    }
}
