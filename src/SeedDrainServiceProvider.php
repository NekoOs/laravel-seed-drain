<?php

namespace NekoOs\LaravelSeedDrain;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use NekoOs\LaravelSeedDrain\Commands\SeedDrainCommand;
use NekoOs\LaravelSeedDrain\Commands\SeedDrainDoctorCommand;
use NekoOs\LaravelSeedDrain\Core\Contracts\QueueStoreInterface;
use NekoOs\LaravelSeedDrain\Core\QueueManager;
use NekoOs\LaravelSeedDrain\Laravel\CacheQueueStore;
use NekoOs\LaravelSeedDrain\Laravel\DatabaseQueueStore;
use NekoOs\LaravelSeedDrain\Laravel\FileQueueStore;

class SeedDrainServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/seed-drain.php', 'seed-drain');

        $this->app->singleton(QueueStoreInterface::class, function ($app) {
            $store = (string) $app['config']->get('seed-drain.store', 'cache');

            if ($store === 'cache') {
                return new CacheQueueStore(
                    $app->make(CacheFactory::class),
                    $app['config']->get('seed-drain.cache_store'),
                    (string) $app['config']->get('seed-drain.cache_key', 'seed-drain:queues'),
                );
            }

            if ($store === 'file') {
                return new FileQueueStore(
                    (string) $app['config']->get(
                        'seed-drain.file_path',
                        storage_path('app/seed-drain/queues.json')
                    ),
                );
            }

            if ($store === 'database') {
                return new DatabaseQueueStore(
                    $app->make(DatabaseManager::class),
                    $app['config']->get('seed-drain.database_connection'),
                    (string) $app['config']->get('seed-drain.database_table', 'seed_drain_queues'),
                    (string) $app['config']->get('seed-drain.database_key', 'default'),
                );
            }

            throw new InvalidArgumentException("Unsupported seed-drain store [$store].");
        });

        $this->app->singleton(QueueManager::class, function ($app) {
            return new QueueManager($app->make(QueueStoreInterface::class));
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $this->publishes([
            __DIR__.'/../config/seed-drain.php' => config_path('seed-drain.php'),
        ], 'seed-drain-config');

        $this->publishes([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'seed-drain-migrations');

        if ($this->app->runningInConsole()) {
            $this->commands([
                SeedDrainCommand::class,
                SeedDrainDoctorCommand::class,
            ]);
        }
    }
}
