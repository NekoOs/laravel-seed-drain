<?php

namespace NekoOs\LaravelSeedDrain\Events;

class SeederSucceeded
{
    public function __construct(
        public string $queue,
        public string $seeder,
    ) {}
}
