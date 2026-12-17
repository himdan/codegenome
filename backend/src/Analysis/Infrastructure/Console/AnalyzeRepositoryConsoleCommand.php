<?php

declare(strict_types=1);

namespace App\Analysis\Infrastructure\Console;

use App\Analysis\Application\Handler\AnalyzeRepositoryHandler;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:analysis:run', description: 'Analyze code evidence for a registered repository.')]
final class AnalyzeRepositoryConsoleCommand extends Command
{
    public function __construct(private readonly AnalyzeRepositoryHandler $handler)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('repository', null, InputOption::VALUE_REQUIRED, 'Repository ID or canonical identity')
            ->addOption('commit', null, InputOption::VALUE_REQUIRED, 'Requested commit SHA')
            ->addOption('scope', null, InputOption::VALUE_REQUIRED, 'Requested scope reference', '')
            ->addOption('mode', null, InputOption::VALUE_REQUIRED, 'change|full', 'change')
            ->addOption('reanalyze', null, InputOption::VALUE_NONE, 'Explicit re-analysis with changed profile');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $repository = (string) ($input->getOption('repository') ?? '');
        if ($repository === '') {
            $output->writeln(json_encode(['error' => ['category' => 'validation', 'message' => '--repository is required.']], JSON_THROW_ON_ERROR));

            return Command::INVALID;
        }
        $result = $this->handler->handle(
            $repository,
            (string) ($input->getOption('scope') ?? ''),
            $input->getOption('commit') === null ? null : (string) $input->getOption('commit'),
            (string) ($input->getOption('mode') ?? 'change'),
            (bool) $input->getOption('reanalyze'),
        );
        $output->writeln(json_encode($result->toArray(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return $result->status === 'failed' ? Command::FAILURE : Command::SUCCESS;
    }
}
