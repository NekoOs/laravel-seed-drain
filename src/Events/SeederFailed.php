<?php

namespace NekoOs\LaravelSeedDrain\Events;

class SeederFailed
{
    public function __construct(
        public string $queue,
        public string $seeder,
        public int $exitCode,
    ) {}
}
