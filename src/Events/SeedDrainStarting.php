<?php

namespace NekoOs\LaravelSeedDrain\Events;

class SeedDrainStarting
{
    /**
     * @param  array<int, string>  $queues
     */
    public function __construct(
        public array $queues,
        public bool $dryRun,
        public bool $dedupe,
    ) {}
}
