<?php

declare(strict_types=1);

namespace App\Ingestion\Infrastructure\Console;

use App\Ingestion\Application\Command\IngestRepositoryCommand;
use App\Ingestion\Application\Handler\IngestRepositoryHandler;
use App\Ingestion\Domain\Exception\RepositoryConflictState;
use App\Ingestion\Domain\Service\SourceReferenceSanitizer;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:ingestion:run', description: 'Ingest Git history evidence for a registered repository (synchronous v1 run).')]
final class IngestRepositoryConsoleCommand extends Command
{
    public function __construct(
        private readonly IngestRepositoryHandler $handler,
        private readonly SourceReferenceSanitizer $sanitizer,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('repository', null, InputOption::VALUE_REQUIRED, 'Repository ID or canonical identity')
            ->addOption('actor', null, InputOption::VALUE_REQUIRED, 'Operator/system actor for audit')
            ->addOption('max-commits', null, InputOption::VALUE_REQUIRED, 'Maximum commits allowed for this run')
            ->addOption('max-runtime-seconds', null, InputOption::VALUE_REQUIRED, 'Maximum runtime allowed for this run');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $repository = (string) $input->getOption('repository');
        if (trim($repository) === '') {
            $output->writeln('<error>--repository is required.</error>');
            return Command::INVALID;
        }

        $maxCommits = $this->positiveIntOption($input->getOption('max-commits'));
        if ($maxCommits === false) {
            $output->writeln('<error>--max-commits must be a positive integer.</error>');
            return Command::INVALID;
        }

        $maxRuntime = $this->positiveIntOption($input->getOption('max-runtime-seconds'));
        if ($maxRuntime === false) {
            $output->writeln('<error>--max-runtime-seconds must be a positive integer.</error>');
            return Command::INVALID;
        }

        $actor = $input->getOption('actor');

        try {
            $result = ($this->handler)(new IngestRepositoryCommand(
                repositoryReference: $repository,
                actor: is_string($actor) ? $actor : null,
                maxCommits: $maxCommits,
                maxRuntimeSeconds: $maxRuntime,
            ));
        } catch (\InvalidArgumentException $e) {
            $output->writeln('<error>Validation error: ' . $e->getMessage() . '</error>');
            return Command::INVALID;
        } catch (RepositoryConflictState $e) {
            $output->writeln(json_encode([
                'status' => 'failed',
                'conflictDetected' => true,
                'error' => ['category' => 'conflict_state', 'message' => $e->getMessage()],
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
            return Command::FAILURE;
        } catch (\Throwable $e) {
            $output->writeln('<error>Internal error: ' . $this->sanitizer->sanitize($e->getMessage()) . '</error>');
            return Command::FAILURE;
        }

        $output->writeln(json_encode($result->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

        return $result->status === 'succeeded' ? Command::SUCCESS : Command::FAILURE;
    }

    /**
     * @return int|null|false null when the option was omitted, false when invalid
     */
    private function positiveIntOption(mixed $value): int|null|false
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (!is_string($value) && !is_int($value)) {
            return false;
        }

        $string = (string) $value;
        if (!ctype_digit($string) || (int) $string < 1) {
            return false;
        }

        return (int) $string;
    }
}
