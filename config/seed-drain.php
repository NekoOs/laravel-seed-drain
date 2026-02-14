<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Queue Store
    |--------------------------------------------------------------------------
    |
    | Storage driver for queued seeders.
    | Supported: "cache", "file", "database"
    |
    */
    'store' => env('SEED_DRAIN_STORE', 'cache'),

    /*
    |--------------------------------------------------------------------------
    | Cache Store
    |--------------------------------------------------------------------------
    |
    | Used only when SEED_DRAIN_STORE=cache.
    | Null means the application's default cache store.
    |
    */
    'cache_store' => env('SEED_DRAIN_CACHE_STORE'),

    /*
    |--------------------------------------------------------------------------
    | Cache Key
    |--------------------------------------------------------------------------
    |
    | Root key where queues are stored as an associative array.
    | Used only when SEED_DRAIN_STORE=cache.
    |
    */
    'cache_key' => env('SEED_DRAIN_CACHE_KEY', 'seed-drain:queues'),

    /*
    |--------------------------------------------------------------------------
    | File Path
    |--------------------------------------------------------------------------
    |
    | Used only when SEED_DRAIN_STORE=file.
    | Set this to a persistent/shared path in deployment environments.
    |
    */
    'file_path' => env('SEED_DRAIN_FILE_PATH', storage_path('app/seed-drain/queues.json')),

    /*
    |--------------------------------------------------------------------------
    | Database Connection
    |--------------------------------------------------------------------------
    |
    | Used only when SEED_DRAIN_STORE=database.
    | Null means the default database connection.
    |
    */
    'database_connection' => env('SEED_DRAIN_DB_CONNECTION'),

    /*
    |--------------------------------------------------------------------------
    | Database Table
    |--------------------------------------------------------------------------
    |
    | Used only when SEED_DRAIN_STORE=database.
    |
    */
    'database_table' => env('SEED_DRAIN_DB_TABLE', 'seed_drain_queues'),

    /*
    |--------------------------------------------------------------------------
    | Database Key
    |--------------------------------------------------------------------------
    |
    | Used only when SEED_DRAIN_STORE=database.
    | Useful to isolate queues per app/environment in a shared table.
    |
    */
    'database_key' => env('SEED_DRAIN_DB_KEY', 'default'),

    /*
    |--------------------------------------------------------------------------
    | Lock Store
    |--------------------------------------------------------------------------
    |
    | Cache store used for seed:drain execution locks.
    | Null/empty means the application's default cache store.
    |
    */
    'lock_store' => env('SEED_DRAIN_LOCK_STORE'),

    /*
    |--------------------------------------------------------------------------
    | Lock Seconds
    |--------------------------------------------------------------------------
    |
    | TTL used by execution locks when running seed:drain.
    |
    */
    'lock_seconds' => (int) env('SEED_DRAIN_LOCK_SECONDS', 300),
];
