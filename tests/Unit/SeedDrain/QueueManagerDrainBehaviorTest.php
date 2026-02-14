<?php

use NekoOs\LaravelSeedDrain\Core\Contracts\QueueStoreInterface;
use NekoOs\LaravelSeedDrain\Core\QueueManager;

it('keeps duplicate seeders in the queue by default', function () {
    $manager = new QueueManager(new class implements QueueStoreInterface
    {
        /** @var array<string, array<int, string>> */
        private array $queues = [];

        public function getAll(): array
        {
            return $this->queues;
        }

        public function putAll(array $queues): void
        {
            $this->queues = $queues;
        }
    });

    $manager->add('demo', 'Database\\Seeders\\ASeeder', 'Database\\Seeders\\ASeeder');

    expect($manager->all('demo'))->toBe([
        'Database\\Seeders\\ASeeder',
        'Database\\Seeders\\ASeeder',
    ]);
});

it('consumes executed seeders from the queue head preserving pending duplicates', function () {
    $manager = new QueueManager(new class implements QueueStoreInterface
    {
        /** @var array<string, array<int, string>> */
        private array $queues = [];

        public function getAll(): array
        {
            return $this->queues;
        }

        public function putAll(array $queues): void
        {
            $this->queues = $queues;
        }
    });

    $manager->add(
        'demo',
        'Database\\Seeders\\ASeeder',
        'Database\\Seeders\\BSeeder',
        'Database\\Seeders\\ASeeder',
        'Database\\Seeders\\CSeeder',
    );

    $manager->consume('demo', 2);

    expect($manager->all('demo'))->toBe([
        'Database\\Seeders\\ASeeder',
        'Database\\Seeders\\CSeeder',
    ]);
});
