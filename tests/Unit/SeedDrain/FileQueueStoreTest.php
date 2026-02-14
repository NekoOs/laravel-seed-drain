<?php

use NekoOs\LaravelSeedDrain\Laravel\FileQueueStore;

it('persists and reloads queues from file storage', function () {
    $path = storage_path('framework/testing/seed-drain/queues-test.json');
    @unlink($path);

    $store = new FileQueueStore($path);

    $store->putAll([
        'demo' => [
            'Database\\Seeders\\ASeeder',
            'Database\\Seeders\\BSeeder',
        ],
    ]);

    $reloaded = new FileQueueStore($path);

    expect($reloaded->getAll())->toBe([
        'demo' => [
            'Database\\Seeders\\ASeeder',
            'Database\\Seeders\\BSeeder',
        ],
    ]);

    @unlink($path);
});

it('returns an empty array when the file does not exist', function () {
    $path = storage_path('framework/testing/seed-drain/not-found-queue.json');
    @unlink($path);

    $store = new FileQueueStore($path);

    expect($store->getAll())->toBe([]);
});
