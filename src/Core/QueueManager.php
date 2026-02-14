<?php

namespace NekoOs\LaravelSeedDrain\Core;

use NekoOs\LaravelSeedDrain\Core\Contracts\QueueStoreInterface;

readonly class QueueManager
{
    public function __construct(private QueueStoreInterface $store) {}

    public function add(string $queue, string ...$seeders): void
    {
        $queue = $this->normalizeQueue($queue);
        $seeders = $this->sanitizeSeeders($seeders);

        if ($seeders === []) {
            return;
        }

        $queues = $this->store->getAll();
        $existing = $queues[$queue] ?? [];
        $queues[$queue] = array_values(array_merge($existing, $seeders));

        $this->store->putAll($queues);
    }

    /**
     * @return array<int, string>
     */
    public function all(string $queue = 'default'): array
    {
        $queue = $this->normalizeQueue($queue);

        return array_values($this->store->getAll()[$queue] ?? []);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function allQueues(): array
    {

        return array_map(function ($seeders) {
            return array_values($seeders);
        }, $this->store->getAll());
    }

    public function clear(?string $queue = 'default'): void
    {
        $queues = $this->store->getAll();

        if ($queue === null) {
            $this->store->putAll([]);

            return;
        }

        $queue = $this->normalizeQueue($queue);
        unset($queues[$queue]);

        $this->store->putAll($queues);
    }

    public function consume(string $queue, int $count): void
    {
        $queue = $this->normalizeQueue($queue);

        if ($count <= 0) {
            return;
        }

        $queues = $this->store->getAll();
        $current = $queues[$queue] ?? [];

        if ($current === []) {
            return;
        }

        $remaining = array_values(array_slice($current, $count));

        if ($remaining === []) {
            unset($queues[$queue]);
        } else {
            $queues[$queue] = $remaining;
        }

        $this->store->putAll($queues);
    }

    /**
     * @param  array<int, string>  $seeders
     */
    public function set(string $queue, array $seeders): void
    {
        $queue = $this->normalizeQueue($queue);
        $seeders = $this->sanitizeSeeders($seeders);

        $queues = $this->store->getAll();

        if ($seeders === []) {
            unset($queues[$queue]);
        } else {
            $queues[$queue] = array_values($seeders);
        }

        $this->store->putAll($queues);
    }

    /**
     * @param  array<int, string>  $raw
     * @return array<int, string>
     */
    public function normalizeQueueList(array $raw): array
    {
        $items = [];

        foreach ($raw as $value) {
            foreach (explode(',', $value) as $piece) {
                $piece = trim($piece);

                if ($piece !== '') {
                    $items[] = $this->normalizeQueue($piece);
                }
            }
        }

        if ($items === []) {
            return ['default'];
        }

        if (in_array('all', $items, true)) {
            $queueNames = array_keys($this->allQueues());

            return $queueNames === [] ? ['default'] : $queueNames;
        }

        return $this->dedupe($items);
    }

    /**
     * @param  array<int, string>  $items
     * @return array<int, string>
     */
    private function dedupe(array $items): array
    {
        return array_values(array_unique($items));
    }

    private function normalizeQueue(string $queue): string
    {
        $normalized = trim($queue);

        return $normalized === '' ? 'default' : $normalized;
    }

    /**
     * @param  array<int, string>  $seeders
     * @return array<int, string>
     */
    private function sanitizeSeeders(array $seeders): array
    {
        $items = [];

        foreach ($seeders as $seeder) {
            $seeder = trim($seeder);

            if ($seeder !== '') {
                $items[] = $seeder;
            }
        }

        return $items;
    }
}
