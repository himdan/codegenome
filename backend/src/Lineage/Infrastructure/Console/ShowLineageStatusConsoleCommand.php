<?php

declare(strict_types=1);

namespace App\Lineage\Infrastructure\Console;

use App\Lineage\Application\Handler\ShowLineageStatusHandler;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:lineage:status', description: 'Show lineage status and events for a repository.')]
final class ShowLineageStatusConsoleCommand extends Command
{
    public function __construct(private readonly ShowLineageStatusHandler $handler)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('repository', null, InputOption::VALUE_REQUIRED, 'Repository ID or canonical identity')
            ->addOption('commit', null, InputOption::VALUE_REQUIRED, 'Commit SHA to inspect')
            ->addOption('entity', null, InputOption::VALUE_REQUIRED, 'Lineage entity ID to inspect');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $repository = (string) ($input->getOption('repository') ?? '');
        if ($repository === '') {
            $output->writeln(json_encode(['error' => ['category' => 'validation', 'message' => '--repository is required.']], JSON_THROW_ON_ERROR));

            return Command::INVALID;
        }

        $commit = $input->getOption('commit');
        $entity = $input->getOption('entity');
        $result = $this->handler->handle($repository, $commit !== null ? (string) $commit : null, $entity !== null ? (string) $entity : null);
        $output->writeln(json_encode($result, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return isset($result['error']) ? Command::FAILURE : Command::SUCCESS;
    }
}
