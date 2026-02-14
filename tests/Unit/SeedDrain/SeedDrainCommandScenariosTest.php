<?php

use NekoOs\LaravelSeedDrain\Support\SeedQueue;

beforeEach(function () {
    config()->set('seed-drain.store', 'database');
    config()->set('seed-drain.database_table', 'seed_drain_queues');
    config()->set('seed-drain.lock_store', 'database');
    config()->set('seed-drain.lock_seconds', 120);
});

it('supports --queue=all and shows each selected queue in dry-run', function () {
    config()->set('seed-drain.database_key', 'scenario-all');

    SeedQueue::clear();
    SeedQueue::on('core')->add('NekoOs\\LaravelSeedDrain\\Tests\\Fixtures\\SeedDrainPassSeeder');
    SeedQueue::on('demo')->add('NekoOs\\LaravelSeedDrain\\Tests\\Fixtures\\SeedDrainPassSeeder');

    $this->artisan('seed:drain', [
        '--queue' => ['all'],
        '--dry-run' => true,
        '--no-lock' => true,
    ])
        ->expectsOutputToContain('Selected queues: core, demo')
        ->expectsOutputToContain('Queue core:')
        ->expectsOutputToContain('Queue demo:')
        ->assertSuccessful();
});

it('keeps duplicates on dry-run dedupe and compacts only execution plan', function () {
    config()->set('seed-drain.database_key', 'scenario-dedupe-dry');

    SeedQueue::clear();
    SeedQueue::on('demo')->add(
        'NekoOs\\LaravelSeedDrain\\Tests\\Fixtures\\SeedDrainPassSeeder',
        'NekoOs\\LaravelSeedDrain\\Tests\\Fixtures\\SeedDrainPassSeeder',
    );

    $this->artisan('seed:drain', [
        '--queue' => ['demo'],
        '--dedupe' => true,
        '--dry-run' => true,
        '--no-lock' => true,
    ])
        ->expectsOutputToContain('[dry-run] NekoOs\\LaravelSeedDrain\\Tests\\Fixtures\\SeedDrainPassSeeder')
        ->assertSuccessful();

    expect(SeedQueue::all('demo'))->toBe([
        'NekoOs\\LaravelSeedDrain\\Tests\\Fixtures\\SeedDrainPassSeeder',
        'NekoOs\\LaravelSeedDrain\\Tests\\Fixtures\\SeedDrainPassSeeder',
    ]);
});

it('applies dedupe when executing and removes successful entries', function () {
    config()->set('seed-drain.database_key', 'scenario-dedupe-run');

    SeedQueue::clear();
    SeedQueue::on('demo')->add(
        'NekoOs\\LaravelSeedDrain\\Tests\\Fixtures\\SeedDrainPassSeeder',
        'NekoOs\\LaravelSeedDrain\\Tests\\Fixtures\\SeedDrainPassSeeder',
    );

    $this->artisan('seed:drain', [
        '--queue' => ['demo'],
        '--dedupe' => true,
        '--force' => true,
        '--no-lock' => true,
    ])->assertSuccessful();

    expect(SeedQueue::all('demo'))->toBe([]);
});

it('supports --clear for selected queue', function () {
    config()->set('seed-drain.database_key', 'scenario-clear');

    SeedQueue::clear();
    SeedQueue::on('demo')->add('NekoOs\\LaravelSeedDrain\\Tests\\Fixtures\\SeedDrainPassSeeder');

    $this->artisan('seed:drain', [
        '--queue' => ['demo'],
        '--clear' => true,
        '--no-lock' => true,
    ])->assertSuccessful();

    expect(SeedQueue::all('demo'))->toBe([]);
});

it('keeps failed seeder and pending ones when continue-on-failure is disabled', function () {
    config()->set('seed-drain.database_key', 'scenario-fail-stop');

    SeedQueue::clear();
    SeedQueue::on('demo')->add(
        'NekoOs\\LaravelSeedDrain\\Tests\\Fixtures\\SeedDrainPassSeeder',
        'NekoOs\\LaravelSeedDrain\\Tests\\Fixtures\\SeedDrainFailSeeder',
        'NekoOs\\LaravelSeedDrain\\Tests\\Fixtures\\SeedDrainPassSeeder',
    );

    $this->artisan('seed:drain', [
        '--queue' => ['demo'],
        '--force' => true,
        '--no-lock' => true,
    ])->assertExitCode(1);

    expect(SeedQueue::all('demo'))->toBe([
        'NekoOs\\LaravelSeedDrain\\Tests\\Fixtures\\SeedDrainFailSeeder',
        'NekoOs\\LaravelSeedDrain\\Tests\\Fixtures\\SeedDrainPassSeeder',
    ]);
});

it('continues after failure and removes only successful indexes', function () {
    config()->set('seed-drain.database_key', 'scenario-fail-continue');

    SeedQueue::clear();
    SeedQueue::on('demo')->add(
        'NekoOs\\LaravelSeedDrain\\Tests\\Fixtures\\SeedDrainPassSeeder',
        'NekoOs\\LaravelSeedDrain\\Tests\\Fixtures\\SeedDrainFailSeeder',
        'NekoOs\\LaravelSeedDrain\\Tests\\Fixtures\\SeedDrainPassSeeder',
    );

    $this->artisan('seed:drain', [
        '--queue' => ['demo'],
        '--continue-on-failure' => true,
        '--force' => true,
        '--no-lock' => true,
    ])->assertExitCode(1);

    expect(SeedQueue::all('demo'))->toBe([
        'NekoOs\\LaravelSeedDrain\\Tests\\Fixtures\\SeedDrainFailSeeder',
    ]);
});

it('fails fast when lock store is invalid', function () {
    config()->set('seed-drain.database_key', 'scenario-lock-invalid');

    SeedQueue::clear();

    $this->artisan('seed:drain', [
        '--queue' => ['demo'],
        '--dry-run' => true,
        '--lock-store' => 'missing_store',
    ])
        ->expectsOutputToContain('Unable to initialize execution lock')
        ->assertExitCode(1);
});

it('can run with --no-lock even if lock store config is invalid', function () {
    config()->set('seed-drain.database_key', 'scenario-no-lock');
    config()->set('seed-drain.lock_store', 'missing_store');

    SeedQueue::clear();

    $this->artisan('seed:drain', [
        '--queue' => ['demo'],
        '--dry-run' => true,
        '--no-lock' => true,
    ])->assertSuccessful();
});
