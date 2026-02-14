<?php

namespace NekoOs\LaravelSeedDrain\Events;

class SeederRunning
{
    public bool $skip = false;

    public function __construct(
        public string $queue,
        public string $seeder,
        public bool $dryRun,
    ) {}

    public function skip(): void
    {
        $this->skip = true;
    }
}
