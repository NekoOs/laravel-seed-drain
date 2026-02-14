<?php

namespace NekoOs\LaravelSeedDrain\Core\Contracts;

interface QueueStoreInterface
{
    /**
     * @return array<string, array<int, string>>
     */
    public function getAll(): array;

    /**
     * @param  array<string, array<int, string>>  $queues
     */
    public function putAll(array $queues): void;
}
