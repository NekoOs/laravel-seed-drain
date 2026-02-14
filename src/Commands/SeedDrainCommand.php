<?php

namespace NekoOs\LaravelSeedDrain\Commands;

use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Contracts\Events\Dispatcher;
use NekoOs\LaravelSeedDrain\Core\QueueManager;
use NekoOs\LaravelSeedDrain\Events\SeederFailed;
use NekoOs\LaravelSeedDrain\Events\SeederRunning;
use NekoOs\LaravelSeedDrain\Events\SeederSkipped;
use NekoOs\LaravelSeedDrain\Events\SeederSucceeded;
use NekoOs\LaravelSeedDrain\Events\SeedDrainFinished;
use NekoOs\LaravelSeedDrain\Events\SeedDrainStarting;
use Throwable;

class SeedDrainCommand extends Command
{
    use ConfirmableTrait;

    protected $signature = 'seed:drain
        {--queue=* : Target queue(s). Supports repeated option and CSV. Use "all" to drain all queues}
        {--dedupe : Remove duplicate seeder classes from the queue before draining}
        {--no-lock : Disable execution lock for this run}
        {--lock-store= : Cache store name used for execution lock}
        {--lock-seconds=300 : Lock TTL in seconds}
        {--dry-run : Show what would run without executing}
        {--clear : Clear target queue(s) without executing}
        {--continue-on-failure : Continue executing seeders after a failure}
        {--force : Force the operation to run in production}';

    protected $description = 'Drain queued seeders registered during migrations.';

    public function handle(QueueManager $manager, CacheFactory $cacheFactory, Dispatcher $events): int
    {
        if (! $this->confirmToProceed()) {
            return self::FAILURE;
        }

        $targetQueues = $manager->normalizeQueueList((array) $this->option('queue'));
        $lock = $this->acquireExecutionLock($targetQueues, $cacheFactory);

        if ($lock === false) {
            return self::FAILURE;
        }

        /** @var Lock|null $lock */
        $continueOnFailure = (bool) $this->option('continue-on-failure');
        $dedupe = (bool) $this->option('dedupe');
        $dryRun = (bool) $this->option('dry-run');
        $events->dispatch(new SeedDrainStarting($targetQueues, $dryRun, $dedupe));

        try {
            if ($this->option('clear')) {
                foreach ($targetQueues as $queue) {
                    $manager->clear($queue);
                    $this->line("Cleared queue: <info>$queue</info>");
                }

                $events->dispatch(new SeedDrainFinished(
                    status: 'cleared',
                    queues: $targetQueues,
                    executedCountByQueue: [],
                    skippedCountByQueue: [],
                    failed: [],
                    dryRun: $dryRun,
                ));

                return self::SUCCESS;
            }

            $plannedByQueue = [];
            foreach ($targetQueues as $queue) {
                $seeders = $manager->all($queue);

                if ($dedupe) {
                    $seeders = array_values(array_unique($seeders));

                    if (! $dryRun) {
                        $manager->clear($queue);

                        if ($seeders !== []) {
                            $manager->add($queue, ...$seeders);
                        }
                    }
                }

                $plannedByQueue[$queue] = $seeders;
            }

            if (collect($plannedByQueue)->flatten()->isEmpty()) {
                $this->info('No queued seeders found for the selected queue(s).');
                $events->dispatch(new SeedDrainFinished(
                    status: 'empty',
                    queues: $targetQueues,
                    executedCountByQueue: [],
                    skippedCountByQueue: [],
                    failed: [],
                    dryRun: $dryRun,
                ));

                return self::SUCCESS;
            }

            $this->line('Selected queues: <info>'.implode(', ', $targetQueues).'</info>');

            $executedCountByQueue = [];
            $skippedCountByQueue = [];
            $succeededIndexesByQueue = [];
            $failed = [];

            foreach ($plannedByQueue as $queue => $seeders) {
                if ($seeders === []) {
                    continue;
                }

                $this->newLine();
                $this->line("Queue <info>$queue</info>:");

                foreach ($seeders as $index => $seeder) {
                    $runningEvent = new SeederRunning($queue, $seeder, $dryRun);
                    $events->dispatch($runningEvent);

                    if ($runningEvent->skip) {
                        $skippedCountByQueue[$queue] = ($skippedCountByQueue[$queue] ?? 0) + 1;
                        $this->line("  - skipped $seeder");
                        $events->dispatch(new SeederSkipped($queue, $seeder, $dryRun));
                        continue;
                    }

                    if ($dryRun) {
                        $this->line("  - [dry-run] $seeder");
                        continue;
                    }

                    $this->line("  - running $seeder");

                    try {
                        $exitCode = $this->call('db:seed', [
                            '--class' => $seeder,
                            '--force' => (bool) $this->option('force'),
                        ]);
                    } catch (Throwable $exception) {
                        $exitCode = self::FAILURE;
                        $this->error('    Exception: '.$exception->getMessage());
                    }

                    if ($exitCode === self::SUCCESS) {
                        $executedCountByQueue[$queue] = ($executedCountByQueue[$queue] ?? 0) + 1;
                        $succeededIndexesByQueue[$queue][$index] = true;
                        $events->dispatch(new SeederSucceeded($queue, $seeder));
                        continue;
                    }

                    $failed[] = [
                        'queue' => $queue,
                        'seeder' => $seeder,
                        'exit_code' => $exitCode,
                    ];

                    $this->error("  - failed $seeder (exit $exitCode)");
                    $events->dispatch(new SeederFailed($queue, $seeder, $exitCode));

                    if (! $continueOnFailure) {
                        break 2;
                    }
                }
            }

            if (! $dryRun) {
                foreach ($plannedByQueue as $queue => $plannedSeeders) {
                    $successfulIndexes = $succeededIndexesByQueue[$queue] ?? [];
                    $remainingSeeders = [];

                    foreach ($plannedSeeders as $index => $plannedSeeder) {
                        if (isset($successfulIndexes[$index])) {
                            continue;
                        }

                        $remainingSeeders[] = $plannedSeeder;
                    }

                    $manager->set($queue, $remainingSeeders);
                }
            }

            $this->newLine();
            if ($dryRun) {
                $this->info('Dry-run completed. No seeders were executed.');
                $events->dispatch(new SeedDrainFinished(
                    status: 'dry-run',
                    queues: $targetQueues,
                    executedCountByQueue: $executedCountByQueue,
                    skippedCountByQueue: $skippedCountByQueue,
                    failed: $failed,
                    dryRun: $dryRun,
                ));

                return self::SUCCESS;
            }

            if ($failed !== []) {
                $this->error('Seed drain completed with failures:');

                foreach ($failed as $item) {
                    $this->line("  - [{$item['queue']}] {$item['seeder']} (exit {$item['exit_code']})");
                }
                $events->dispatch(new SeedDrainFinished(
                    status: 'failed',
                    queues: $targetQueues,
                    executedCountByQueue: $executedCountByQueue,
                    skippedCountByQueue: $skippedCountByQueue,
                    failed: $failed,
                    dryRun: $dryRun,
                ));

                return self::FAILURE;
            }

            $total = array_sum($executedCountByQueue);
            $this->info("Seed drain completed successfully. Executed $total seeder(s).");
            $events->dispatch(new SeedDrainFinished(
                status: 'success',
                queues: $targetQueues,
                executedCountByQueue: $executedCountByQueue,
                skippedCountByQueue: $skippedCountByQueue,
                failed: $failed,
                dryRun: $dryRun,
            ));

            return self::SUCCESS;
        } finally {
            if ($lock instanceof Lock) {
                $lock->release();
            }
        }
    }

    private function acquireExecutionLock(array $targetQueues, CacheFactory $cacheFactory): Lock|false|null
    {
        if ((bool) $this->option('no-lock')) {
            return null;
        }

        $lockStore = trim((string) ($this->option('lock-store') ?: config('seed-drain.lock_store', '')));
        $lockSeconds = (int) $this->option('lock-seconds');

        if ($lockSeconds <= 0) {
            $lockSeconds = (int) config('seed-drain.lock_seconds', 300);
        }

        $lockName = 'seed-drain:lock:'.sha1(implode('|', $targetQueues));

        try {
            $store = $lockStore === ''
                ? $cacheFactory->store()
                : $cacheFactory->store($lockStore);

            $lock = $store->lock($lockName, $lockSeconds);
        } catch (Throwable $exception) {
            $this->error('Unable to initialize execution lock. Use --no-lock to bypass.');
            $this->line($exception->getMessage());

            return false;
        }

        if (! $lock->get()) {
            $this->warn('Another seed:drain process is already running for the selected queue set.');

            return false;
        }

        return $lock;
    }
}
