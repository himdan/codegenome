<?php

declare(strict_types=1);

namespace App\Ingestion\Infrastructure\Console;

use App\Ingestion\Infrastructure\Persistence\DoctrineIngestionRunStore;
use App\Ingestion\Infrastructure\Persistence\DoctrineRepositoryRegistrationStore;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:ingestion:status', description: 'Show ingestion run or repository ingestion status safely.')]
final class IngestionStatusConsoleCommand extends Command
{
    public function __construct(
        private readonly DoctrineRepositoryRegistrationStore $repositories,
        private readonly DoctrineIngestionRunStore $runs,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('repository', null, InputOption::VALUE_REQUIRED, 'Repository ID or canonical identity')
            ->addOption('run', null, InputOption::VALUE_REQUIRED, 'Ingestion run ID');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $runId = $input->getOption('run');
        if (is_string($runId) && trim($runId) !== '') {
            $run = $this->runs->findRunById($runId);
            if ($run === null) {
                $output->writeln('<error>Ingestion run not found: ' . $runId . '</error>');
                return Command::FAILURE;
            }

            $output->writeln(json_encode($run, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
            return Command::SUCCESS;
        }

        $reference = (string) $input->getOption('repository');
        if (trim($reference) === '') {
            $output->writeln('<error>--repository or --run is required.</error>');
            return Command::INVALID;
        }

        try {
            $repository = $this->repositories->findById($reference)
                ?? $this->repositories->findByCanonicalIdentity($reference);

            if ($repository === null) {
                $output->writeln('<error>Repository not found: ' . $reference . '</error>');
                return Command::FAILURE;
            }

            $status = $this->repositories->getStatus((string) $repository['id']);
            $output->writeln(json_encode($status, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
            return Command::SUCCESS;
        } catch (\InvalidArgumentException $e) {
            $output->writeln('<error>' . $e->getMessage() . '</error>');
            return Command::FAILURE;
        }
    }
}
