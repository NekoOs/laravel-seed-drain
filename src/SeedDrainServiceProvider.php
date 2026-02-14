<?php

namespace NekoOs\LaravelSeedDrain;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Support\ServiceProvider;
use NekoOs\LaravelSeedDrain\Commands\SeedDrainCommand;
use NekoOs\LaravelSeedDrain\Core\Contracts\QueueStoreInterface;
use NekoOs\LaravelSeedDrain\Core\QueueManager;
use NekoOs\LaravelSeedDrain\Laravel\CacheQueueStore;

class SeedDrainServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/seed-drain.php', 'seed-drain');

        $this->app->singleton(QueueStoreInterface::class, function ($app) {
            return new CacheQueueStore(
                $app->make(CacheFactory::class),
                $app['config']->get('seed-drain.cache_store'),
                (string) $app['config']->get('seed-drain.cache_key', 'seed-drain:queues'),
            );
        });

        $this->app->singleton(QueueManager::class, function ($app) {
            return new QueueManager($app->make(QueueStoreInterface::class));
        });
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/seed-drain.php' => config_path('seed-drain.php'),
        ], 'seed-drain-config');

        if ($this->app->runningInConsole()) {
            $this->commands([
                SeedDrainCommand::class,
            ]);
        }
    }
}
