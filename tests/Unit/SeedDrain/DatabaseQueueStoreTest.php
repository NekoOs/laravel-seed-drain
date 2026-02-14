<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use NekoOs\LaravelSeedDrain\Laravel\DatabaseQueueStore;

beforeEach(function () {
    Schema::dropIfExists('seed_drain_queues_test');
    Schema::create('seed_drain_queues_test', function ($table) {
        $table->id();
        $table->string('queue_key', 191)->unique();
        $table->longText('payload');
        $table->timestamps();
    });
});

afterEach(function () {
    Schema::dropIfExists('seed_drain_queues_test');
});

it('persists and reads queues from database storage', function () {
    $store = new DatabaseQueueStore(
        app('db'),
        null,
        'seed_drain_queues_test',
        'default',
    );

    $store->putAll([
        'demo' => [
            'Database\\Seeders\\ASeeder',
            'Database\\Seeders\\BSeeder',
        ],
    ]);

    expect($store->getAll())->toBe([
        'demo' => [
            'Database\\Seeders\\ASeeder',
            'Database\\Seeders\\BSeeder',
        ],
    ]);
});

it('isolates queue payload by database key in the same table', function () {
    $defaultStore = new DatabaseQueueStore(
        app('db'),
        null,
        'seed_drain_queues_test',
        'default',
    );

    $demoStore = new DatabaseQueueStore(
        app('db'),
        null,
        'seed_drain_queues_test',
        'demo-env',
    );

    $defaultStore->putAll(['demo' => ['Database\\Seeders\\ASeeder']]);
    $demoStore->putAll(['demo' => ['Database\\Seeders\\BSeeder']]);

    expect($defaultStore->getAll())->toBe(['demo' => ['Database\\Seeders\\ASeeder']]);
    expect($demoStore->getAll())->toBe(['demo' => ['Database\\Seeders\\BSeeder']]);

    expect(DB::table('seed_drain_queues_test')->count())->toBe(2);
});
