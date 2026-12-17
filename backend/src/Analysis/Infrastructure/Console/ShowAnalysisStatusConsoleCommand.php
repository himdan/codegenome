<?php

declare(strict_types=1);

namespace App\Analysis\Infrastructure\Console;

use App\Analysis\Application\Handler\ShowAnalysisStatusHandler;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:analysis:status', description: 'Show analysis run, commit, or file evidence safely.')]
final class ShowAnalysisStatusConsoleCommand extends Command
{
    public function __construct(private readonly ShowAnalysisStatusHandler $handler)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('repository', null, InputOption::VALUE_REQUIRED, 'Repository ID or canonical identity')
            ->addOption('run', null, InputOption::VALUE_REQUIRED, 'Analysis run ID')
            ->addOption('commit', null, InputOption::VALUE_REQUIRED, 'Commit SHA')
            ->addOption('files', null, InputOption::VALUE_NONE, 'Include per-file evidence');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $repository = $input->getOption('repository');
        $run = $input->getOption('run');
        $commit = $input->getOption('commit');
        if ($repository === null && $run === null) {
            $output->writeln(json_encode(['error' => ['category' => 'validation', 'message' => '--repository or --run is required.']], JSON_THROW_ON_ERROR));

            return Command::INVALID;
        }
        $payload = $this->handler->handle(
            $repository === null ? null : (string) $repository,
            $run === null ? null : (string) $run,
            $commit === null ? null : (string) $commit,
            ['files' => (bool) $input->getOption('files')],
        );
        $output->writeln(json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return isset($payload['error']) ? Command::FAILURE : Command::SUCCESS;
    }
}
