<?php

namespace NekoOs\LaravelSeedDrain\Events;

class SeedDrainFinished
{
    /**
     * @param  array<int, string>  $queues
     * @param  array<string, int>  $executedCountByQueue
     * @param  array<string, int>  $skippedCountByQueue
     * @param  array<int, array{queue: string, seeder: string, exit_code: int}>  $failed
     */
    public function __construct(
        public string $status,
        public array $queues,
        public array $executedCountByQueue,
        public array $skippedCountByQueue,
        public array $failed,
        public bool $dryRun,
    ) {}
}
