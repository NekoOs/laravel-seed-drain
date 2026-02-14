<?php

namespace NekoOs\LaravelSeedDrain\Support;

use NekoOs\LaravelSeedDrain\Core\QueueManager;

class SeedQueue
{
    public static function add(string ...$seeders): void
    {
        static::manager()->add('default', ...$seeders);
    }

    public static function on(string $queue): QueueBuilder
    {
        return new QueueBuilder(static::manager(), $queue);
    }

    /**
     * @return array<int, string>
     */
    public static function all(string $queue = 'default'): array
    {
        return static::manager()->all($queue);
    }

    public static function clear(?string $queue = 'default'): void
    {
        static::manager()->clear($queue);
    }

    private static function manager(): QueueManager
    {
        return app(QueueManager::class);
    }
}
