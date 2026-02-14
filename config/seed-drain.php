<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Queue Store
    |--------------------------------------------------------------------------
    |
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
    |
    */
    'cache_key' => env('SEED_DRAIN_CACHE_KEY', 'seed-drain:queues'),
];
