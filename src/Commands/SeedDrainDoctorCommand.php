<?php

namespace NekoOs\LaravelSeedDrain\Commands;

use Illuminate\Console\Command;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use NekoOs\LaravelSeedDrain\Core\QueueManager;
use Throwable;

class SeedDrainDoctorCommand extends Command
{
    protected $signature = 'seed:drain:doctor
        {--queue=* : Target queue(s). Supports repeated option and CSV. Use "all" to inspect all queues}';

    protected $description = 'Show seed-drain operational diagnostics (store, lock, and queue status).';

    public function handle(QueueManager $manager, CacheFactory $cacheFactory): int
    {
        $configuredStore = (string) config('seed-drain.store', 'cache');
        $targetQueues = $manager->normalizeQueueList((array) $this->option('queue'));

        $this->line('Seed Drain diagnostics');
        $this->line('----------------------');
        $this->line('Queue store: <info>'.$configuredStore.'</info>');

        if ($configuredStore === 'cache') {
            $cacheStore = (string) (config('seed-drain.cache_store') ?? config('cache.default', ''));
            $cacheKey = (string) config('seed-drain.cache_key', 'seed-drain:queues');

            $this->line('Cache store: <info>'.$cacheStore.'</info>');
            $this->line('Cache key: <info>'.$cacheKey.'</info>');
        }

        if ($configuredStore === 'file') {
            $filePath = (string) config('seed-drain.file_path', storage_path('app/seed-drain/queues.json'));
            $exists = is_file($filePath) ? 'yes' : 'no';

            $this->line('File path: <info>'.$filePath.'</info>');
            $this->line('File exists: <info>'.$exists.'</info>');
        }

        if ($configuredStore === 'database') {
            $connection = (string) (config('seed-drain.database_connection') ?? config('database.default', ''));
            $table = (string) config('seed-drain.database_table', 'seed_drain_queues');
            $key = (string) config('seed-drain.database_key', 'default');

            $this->line('DB connection: <info>'.$connection.'</info>');
            $this->line('DB table: <info>'.$table.'</info>');
            $this->line('DB key: <info>'.$key.'</info>');
        }

        $lockStore = trim((string) (config('seed-drain.lock_store') ?? ''));
        $resolvedLockStore = $lockStore === '' ? (string) config('cache.default', '') : $lockStore;
        $lockSeconds = (int) config('seed-drain.lock_seconds', 300);
        $lockStatus = $this->detectLockStatus($cacheFactory, $lockStore);

        $this->line('Lock store: <info>'.$resolvedLockStore.'</info>');
        $this->line('Lock TTL seconds: <info>'.$lockSeconds.'</info>');
        $this->line('Lock support: <info>'.$lockStatus.'</info>');

        $this->newLine();
        $this->line('Selected queues: <info>'.implode(', ', $targetQueues).'</info>');

        $total = 0;
        foreach ($targetQueues as $queue) {
            $count = count($manager->all($queue));
            $total += $count;
            $this->line("  - $queue: <info>$count</info> seeder(s) queued");
        }

        $this->newLine();
        $this->line('Total queued seeders (selected queues): <info>'.$total.'</info>');

        return self::SUCCESS;
    }

    private function detectLockStatus(CacheFactory $cacheFactory, string $lockStore): string
    {
        try {
            $store = $lockStore === ''
                ? $cacheFactory->store()
                : $cacheFactory->store($lockStore);

            $lock = $store->lock('seed-drain:doctor:'.uniqid('', true), 1);

            if (! $lock->get()) {
                return 'available (busy during check)';
            }

            $lock->release();

            return 'available';
        } catch (Throwable) {
            return 'unavailable';
        }
    }
}
