<?php

namespace NekoOs\LaravelSeedDrain\Commands;

use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;
use NekoOs\LaravelSeedDrain\Core\QueueManager;

class SeedDrainCommand extends Command
{
    use ConfirmableTrait;

    protected $signature = 'seed:drain
        {--queue=* : Target queue(s). Supports repeated option and CSV. Use "all" to drain all queues}
        {--dry-run : Show what would run without executing}
        {--clear : Clear target queue(s) without executing}
        {--continue-on-failure : Continue executing seeders after a failure}
        {--force : Force the operation to run in production}';

    protected $description = 'Drain queued seeders registered during migrations.';

    public function handle(QueueManager $manager): int
    {
        if (! $this->confirmToProceed()) {
            return self::FAILURE;
        }

        $targetQueues = $manager->normalizeQueueList((array) $this->option('queue'));
        $continueOnFailure = (bool) $this->option('continue-on-failure');
        $dryRun = (bool) $this->option('dry-run');

        if ($this->option('clear')) {
            foreach ($targetQueues as $queue) {
                $manager->clear($queue);
                $this->line("Cleared queue: <info>$queue</info>");
            }

            return self::SUCCESS;
        }

        $plannedByQueue = [];
        foreach ($targetQueues as $queue) {
            $plannedByQueue[$queue] = $manager->all($queue);
        }

        if (collect($plannedByQueue)->flatten()->isEmpty()) {
            $this->info('No queued seeders found for the selected queue(s).');

            return self::SUCCESS;
        }

        $this->line('Selected queues: <info>'.implode(', ', $targetQueues).'</info>');

        $executedByQueue = [];
        $failed = [];

        foreach ($plannedByQueue as $queue => $seeders) {
            if ($seeders === []) {
                continue;
            }

            $this->newLine();
            $this->line("Queue <info>$queue</info>:");

            foreach ($seeders as $seeder) {
                if ($dryRun) {
                    $this->line("  - [dry-run] $seeder");
                    continue;
                }

                $this->line("  - running $seeder");

                $exitCode = $this->call('db:seed', [
                    '--class' => $seeder,
                    '--force' => (bool) $this->option('force'),
                ]);

                if ($exitCode === self::SUCCESS) {
                    $executedByQueue[$queue][] = $seeder;
                    continue;
                }

                $failed[] = [
                    'queue' => $queue,
                    'seeder' => $seeder,
                    'exit_code' => $exitCode,
                ];

                $this->error("  - failed $seeder (exit $exitCode)");

                if (! $continueOnFailure) {
                    break 2;
                }
            }
        }

        if (! $dryRun) {
            foreach ($executedByQueue as $queue => $executedSeeders) {
                $manager->remove($queue, $executedSeeders);
            }
        }

        $this->newLine();
        if ($dryRun) {
            $this->info('Dry-run completed. No seeders were executed.');

            return self::SUCCESS;
        }

        if ($failed !== []) {
            $this->error('Seed drain completed with failures:');

            foreach ($failed as $item) {
                $this->line("  - [{$item['queue']}] {$item['seeder']} (exit {$item['exit_code']})");
            }

            return self::FAILURE;
        }

        $total = collect($executedByQueue)->flatten()->count();
        $this->info("Seed drain completed successfully. Executed $total seeder(s).");

        return self::SUCCESS;
    }
}
