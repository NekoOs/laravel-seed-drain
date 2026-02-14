# Laravel Seed Drain

**Languages:** English | [Español](README.es.md)

Incremental seed execution aligned with migrations, without extra schema.

`artisan migrate --seed` is useful for initial bootstrap, but it falls short in continuous automation workflows:

- Migrations have native incremental control.
- Seeders do not provide that same control by default.
- In repeated deployments, `db:seed` can be hard to scope to the right moment.

`laravel-seed-drain` simplifies this with an explicit temporary seeder queue, without creating additional database tables.

## What Problem It Solves

- Execute only relevant seeders after migrations.
- Avoid introducing extra tracking schema for seeder execution.
- Keep CI/CD workflows simple for development and production.
- Optionally separate seeders by logical queues (`default`, `core`, `demo`).

## Core Idea

Register seeders during migration `up()`.

Then execute a dedicated command to drain them.

```bash
php artisan migrate --force
php artisan seed:drain --force
```

## Proposed Public API

Default usage (`default` queue):

```php
use NekoOs\LaravelSeedDrain\Support\SeedQueue;

SeedQueue::add(
    \Database\Seeders\UsersSeeder::class,
    \Database\Seeders\SessionSeeder::class,
);
```

Explicit queues (fluent API):

```php
use NekoOs\LaravelSeedDrain\Support\SeedQueue;

SeedQueue::on('core')->add(
    \Database\Seeders\PermissionsSeeder::class,
    \Database\Seeders\StatusesSeeder::class,
);

SeedQueue::on('demo')->add(
    \Database\Seeders\DemoUsersSeeder::class,
);
```

By default, duplicate seeders are kept in the queue and executed in order.

## Migration Example

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use NekoOs\LaravelSeedDrain\Support\SeedQueue;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        SeedQueue::add(\Database\Seeders\CustomersBaseSeeder::class);
        SeedQueue::on('demo')->add(\Database\Seeders\DemoCustomersSeeder::class);
    }
};
```

## `seed:drain` Command

Suggested options:

- `--queue=default`
- `--queue=core --queue=demo` (repeatable)
- `--queue=core,demo` (CSV)
- `--queue=all`
- `--dedupe` (remove duplicates before draining)
- `--dry-run`
- `--clear`
- `--continue-on-failure`
- `--force`

Examples:

```bash
# Default queue
php artisan seed:drain --force

# Multiple queues
php artisan seed:drain --queue=core --queue=demo --force

# All queues
php artisan seed:drain --queue=all --force

# Inspection only
php artisan seed:drain --queue=core --dry-run

# Drain with duplicate cleanup
php artisan seed:drain --queue=core --dedupe --force
```

## Recommended Automation

Development:

```bash
php artisan migrate --force
php artisan seed:drain --queue=default --queue=demo --force
```

Production:

```bash
php artisan migrate --force
php artisan seed:drain --queue=default --force
```

## Package Philosophy

- No environment-specific magic in the package core.
- No extra database tables.
- Explicit API for technical teams.
- Clean integration with existing pipelines.

## Best Practices

- Make seeders idempotent (`upsert`, `updateOrCreate`, `firstOrCreate`).
- Keep demo seeders separate from functional seeders.
- Use `--dry-run` in CI when you need auditability before execution.

## Status

This README defines the target contract and API direction for the package.
