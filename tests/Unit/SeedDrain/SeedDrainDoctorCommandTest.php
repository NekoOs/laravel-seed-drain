<?php

use NekoOs\LaravelSeedDrain\Support\SeedQueue;

it('shows queue diagnostics for selected queues', function () {
    config()->set('seed-drain.store', 'database');
    config()->set('seed-drain.database_table', 'seed_drain_queues');
    config()->set('seed-drain.database_key', 'doctor-test');
    config()->set('seed-drain.lock_store', 'database');
    config()->set('seed-drain.lock_seconds', 120);

    SeedQueue::clear();
    SeedQueue::on('demo')->add(
        'Database\\Seeders\\CustomerSeeder',
        'Database\\Seeders\\ProductSeeder',
    );
    SeedQueue::on('core')->add('Database\\Seeders\\ServiceSeeder');

    $this->artisan('seed:drain:doctor', [
        '--queue' => ['core', 'demo'],
    ])
        ->expectsOutputToContain('Queue store: database')
        ->expectsOutputToContain('Lock store: database')
        ->expectsOutputToContain('Selected queues: core, demo')
        ->expectsOutputToContain('core: 1 seeder(s) queued')
        ->expectsOutputToContain('demo: 2 seeder(s) queued')
        ->expectsOutputToContain('Total queued seeders (selected queues): 3')
        ->assertSuccessful();
});
