<?php

declare(strict_types=1);

namespace App\Lineage\Infrastructure\Console;

use App\Lineage\Application\Handler\RunLineageHandler;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:lineage:run', description: 'Compute deterministic code lineage for a registered repository.')]
final class RunLineageConsoleCommand extends Command
{
    public function __construct(private readonly RunLineageHandler $handler)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('repository', null, InputOption::VALUE_REQUIRED, 'Repository ID or canonical identity');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $repository = (string) ($input->getOption('repository') ?? '');
        if ($repository === '') {
            $output->writeln(json_encode(['error' => ['category' => 'validation', 'message' => '--repository is required.']], JSON_THROW_ON_ERROR));

            return Command::INVALID;
        }

        try {
            $result = $this->handler->handle($repository);
        } catch (\Throwable) {
            $result = ['error' => ['category' => 'runtime', 'message' => 'Lineage run failed.']];
        }
        $output->writeln(json_encode($result, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return isset($result['error']) ? Command::FAILURE : Command::SUCCESS;
    }
}
