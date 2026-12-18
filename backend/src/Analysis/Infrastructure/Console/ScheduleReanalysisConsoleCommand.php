<?php

declare(strict_types=1);

namespace App\Analysis\Infrastructure\Console;

use App\Analysis\Application\Handler\ScheduleReanalysisHandler;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:analysis:schedule-reanalysis', description: 'Enqueue re-analysis for repositories whose analysis profile drifted.')]
final class ScheduleReanalysisConsoleCommand extends Command
{
    public function __construct(
        private readonly ScheduleReanalysisHandler $handler,
        private readonly int $intervalSeconds,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('once', null, InputOption::VALUE_NONE, 'Run one scan and exit')
            ->addOption('interval', null, InputOption::VALUE_REQUIRED, 'Seconds between scans in loop mode', (string) $this->intervalSeconds);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $once = (bool) $input->getOption('once');
        $interval = max(1, (int) $input->getOption('interval'));

        do {
            $summary = $this->handler->handle(new \DateTimeImmutable());
            $output->writeln(json_encode($summary, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            if (!$once) {
                sleep($interval);
            }
        } while (!$once);

        return Command::SUCCESS;
    }
}
