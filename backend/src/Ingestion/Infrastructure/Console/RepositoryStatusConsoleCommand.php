<?php

declare(strict_types=1);

namespace App\Ingestion\Infrastructure\Console;

use App\Ingestion\Infrastructure\Persistence\DoctrineRepositoryRegistrationStore;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:repository:status', description: 'Show repository ingestion status, last run, and watermark.')]
final class RepositoryStatusConsoleCommand extends Command
{
    public function __construct(private readonly DoctrineRepositoryRegistrationStore $repositories)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('repository', null, InputOption::VALUE_REQUIRED, 'Repository ID');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $id = (string) $input->getOption('repository');
        if (trim($id) === '') {
            $output->writeln('<error>--repository is required.</error>');
            return Command::INVALID;
        }
        try {
            $status = $this->repositories->getStatus($id);
            $output->writeln(json_encode($status, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
            return Command::SUCCESS;
        } catch (\InvalidArgumentException $e) {
            $output->writeln('<error>' . $e->getMessage() . '</error>');
            return Command::FAILURE;
        }
    }
}
