<?php

declare(strict_types=1);

namespace App\Ingestion\Infrastructure\Console;

use App\Ingestion\Application\Command\ResolveIngestionConflictCommand;
use App\Ingestion\Application\Handler\ResolveIngestionConflictHandler;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:repository:resolve-conflict', description: 'Record an explicit operator resolution for a repository conflict state.')]
final class ResolveIngestionConflictConsoleCommand extends Command
{
    public function __construct(private readonly ResolveIngestionConflictHandler $handler)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('repository', null, InputOption::VALUE_REQUIRED, 'Repository ID or canonical identity')
            ->addOption('actor', null, InputOption::VALUE_REQUIRED, 'Operator identity recorded for audit')
            ->addOption('reason', null, InputOption::VALUE_REQUIRED, 'Human-readable resolution reason')
            ->addOption('note', null, InputOption::VALUE_OPTIONAL, 'Optional sanitized details');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $repository = (string) $input->getOption('repository');
        $actor = (string) $input->getOption('actor');
        $reason = (string) $input->getOption('reason');
        $note = $input->getOption('note');

        if (trim($repository) === '') {
            $output->writeln('<error>--repository is required.</error>');
            return Command::INVALID;
        }
        if (trim($actor) === '') {
            $output->writeln('<error>--actor is required.</error>');
            return Command::INVALID;
        }
        if (trim($reason) === '') {
            $output->writeln('<error>--reason is required.</error>');
            return Command::INVALID;
        }

        try {
            $result = ($this->handler)(new ResolveIngestionConflictCommand(
                repositoryReference: $repository,
                actor: $actor,
                reason: $reason,
                note: is_string($note) ? $note : null,
            ));
        } catch (\InvalidArgumentException $e) {
            $output->writeln('<error>Validation error: ' . $e->getMessage() . '</error>');
            return Command::INVALID;
        } catch (\DomainException $e) {
            $output->writeln('<error>Conflict state: ' . $e->getMessage() . '</error>');
            return Command::FAILURE;
        } catch (\Throwable $e) {
            $output->writeln('<error>Internal error: ' . $e->getMessage() . '</error>');
            return Command::FAILURE;
        }

        $output->writeln(json_encode($result->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

        return Command::SUCCESS;
    }
}
