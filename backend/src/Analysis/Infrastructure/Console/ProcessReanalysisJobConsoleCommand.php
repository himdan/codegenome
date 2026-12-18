<?php

declare(strict_types=1);

namespace App\Analysis\Infrastructure\Console;

use App\Analysis\Application\Handler\ProcessReanalysisJobHandler;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:analysis:worker', description: 'Claim and process queued background re-analysis jobs.')]
final class ProcessReanalysisJobConsoleCommand extends Command
{
    public function __construct(
        private readonly ProcessReanalysisJobHandler $handler,
        private readonly int $limit,
        private readonly int $pollSeconds,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('once', null, InputOption::VALUE_NONE, 'Process one batch and exit')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Maximum jobs claimed per batch', (string) $this->limit)
            ->addOption('poll', null, InputOption::VALUE_REQUIRED, 'Seconds to wait when no job is available', (string) $this->pollSeconds);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $once = (bool) $input->getOption('once');
        $limit = max(1, (int) $input->getOption('limit'));
        $poll = max(1, (int) $input->getOption('poll'));

        do {
            $summary = $this->handler->handle($limit, new \DateTimeImmutable());
            $output->writeln(json_encode($summary, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            if (!$once) {
                sleep($summary['jobs_claimed'] === 0 ? $poll : 0);
            }
        } while (!$once);

        return Command::SUCCESS;
    }
}
