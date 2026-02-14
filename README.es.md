# Laravel Seed Drain

**Idiomas:** [English](README.md) | Español

Ejecución incremental de seeders alineada con migraciones, sin esquema adicional.

`artisan migrate --seed` es útil para el bootstrap inicial, pero se queda corto en automatizaciones continuas:

- Las migraciones tienen control incremental nativo.
- Los seeders no tienen ese mismo control por defecto.
- En despliegues repetidos, `db:seed` puede ser difícil de acotar al momento correcto.

`laravel-seed-drain` simplifica este flujo con una cola temporal y explícita de seeders, sin crear tablas adicionales.

## Qué Problema Resuelve

- Ejecutar solo seeders relevantes después de migraciones.
- Evitar agregar estructuras extra para rastrear ejecución de seeders.
- Mantener pipelines CI/CD simples para desarrollo y producción.
- Separar seeders por colas lógicas (`default`, `core`, `demo`) cuando sea necesario.

## Idea Principal

Durante `up()` de las migraciones registras seeders en una cola.

Después ejecutas un comando dedicado para drenarla.

```bash
php artisan migrate --force
php artisan seed:drain --force
```

## API Pública Propuesta

Uso normal (cola `default`):

```php
use NekoOs\LaravelSeedDrain\Support\SeedQueue;

SeedQueue::add(
    \Database\Seeders\UsersSeeder::class,
    \Database\Seeders\SessionSeeder::class,
);
```

Uso con colas explícitas (API fluida):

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

Por defecto, los seeders duplicados se conservan en la cola y se ejecutan en orden.

## Ejemplo en Migración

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

## Comando `seed:drain`

Opciones sugeridas:

- `--queue=default`
- `--queue=core --queue=demo` (repetible)
- `--queue=core,demo` (CSV)
- `--queue=all`
- `--dedupe` (elimina duplicados antes de drenar)
- `--dry-run`
- `--clear`
- `--continue-on-failure`
- `--force`

Ejemplos:

```bash
# Cola por defecto
php artisan seed:drain --force

# Varias colas
php artisan seed:drain --queue=core --queue=demo --force

# Todas las colas
php artisan seed:drain --queue=all --force

# Solo inspección
php artisan seed:drain --queue=core --dry-run

# Drenar limpiando duplicados
php artisan seed:drain --queue=core --dedupe --force
```

## Automatización Recomendada

Desarrollo:

```bash
php artisan migrate --force
php artisan seed:drain --queue=default --queue=demo --force
```

Producción:

```bash
php artisan migrate --force
php artisan seed:drain --queue=default --force
```

## Filosofía del Paquete

- Sin magia por ambiente en el núcleo del paquete.
- Sin tablas extra.
- API explícita para equipos técnicos.
- Integración limpia con pipelines existentes.

## Buenas Prácticas

- Haz seeders idempotentes (`upsert`, `updateOrCreate`, `firstOrCreate`).
- Separa seeders de demo de seeders funcionales.
- Usa `--dry-run` en CI cuando necesites auditar antes de ejecutar.

## Estado

Este README define el contrato objetivo y la dirección de la API del paquete.
