<?php

use Illuminate\Support\Facades\Event;
use NekoOs\LaravelSeedDrain\Events\SeedDrainFinished;
use NekoOs\LaravelSeedDrain\Events\SeedDrainStarting;
use NekoOs\LaravelSeedDrain\Events\SeederRunning;
use NekoOs\LaravelSeedDrain\Support\SeedQueue;

it('allows conditional skip via SeederRunning event listener', function () {
    config()->set('seed-drain.store', 'database');
    config()->set('seed-drain.database_table', 'seed_drain_queues');
    config()->set('seed-drain.database_key', 'events-skip-test');

    SeedQueue::clear();
    SeedQueue::on('demo')->add('NekoOs\\LaravelSeedDrain\\Tests\\Fixtures\\NeverRunSeeder');

    app('events')->listen(SeederRunning::class, function (SeederRunning $event): void {
        if ($event->seeder === 'NekoOs\\LaravelSeedDrain\\Tests\\Fixtures\\NeverRunSeeder') {
            $event->skip();
        }
    });

    $this->artisan('seed:drain', [
        '--queue' => ['demo'],
        '--no-lock' => true,
        '--force' => true,
    ])
        ->expectsOutputToContain('skipped NekoOs\\LaravelSeedDrain\\Tests\\Fixtures\\NeverRunSeeder')
        ->assertSuccessful();

    expect(SeedQueue::all('demo'))->toBe([
        'NekoOs\\LaravelSeedDrain\\Tests\\Fixtures\\NeverRunSeeder',
    ]);
});

it('dispatches start and finish events during drain', function () {
    config()->set('seed-drain.store', 'database');
    config()->set('seed-drain.database_table', 'seed_drain_queues');
    config()->set('seed-drain.database_key', 'events-dispatch-test');

    SeedQueue::clear();
    SeedQueue::on('demo')->add('Database\\Seeders\\CustomerSeeder');

    Event::fake([
        SeedDrainStarting::class,
        SeedDrainFinished::class,
    ]);

    $this->artisan('seed:drain', [
        '--queue' => ['demo'],
        '--dry-run' => true,
        '--no-lock' => true,
    ])->assertSuccessful();

    Event::assertDispatched(SeedDrainStarting::class);
    Event::assertDispatched(SeedDrainFinished::class, function (SeedDrainFinished $event): bool {
        return $event->status === 'dry-run' && $event->queues === ['demo'];
    });
});
