<?php

namespace NekoOs\LaravelSeedDrain\Events;

class SeederSkipped
{
    public function __construct(
        public string $queue,
        public string $seeder,
        public bool $dryRun,
    ) {}
}
