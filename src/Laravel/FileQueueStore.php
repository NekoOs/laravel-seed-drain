<?php

namespace NekoOs\LaravelSeedDrain\Laravel;

use NekoOs\LaravelSeedDrain\Core\Contracts\QueueStoreInterface;

class FileQueueStore implements QueueStoreInterface
{
    public function __construct(
        private readonly string $path,
    ) {}

    public function getAll(): array
    {
        if (! is_file($this->path)) {
            return [];
        }

        $contents = file_get_contents($this->path);

        if ($contents === false || $contents === '') {
            return [];
        }

        $decoded = json_decode($contents, true);

        return is_array($decoded) ? $decoded : [];
    }

    public function putAll(array $queues): void
    {
        $directory = dirname($this->path);

        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }

        file_put_contents(
            $this->path,
            json_encode($queues, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );
    }
}
