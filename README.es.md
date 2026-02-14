# Laravel Seed Drain

[![CI Checks](https://github.com/nekoos/laravel-seed-drain/actions/workflows/ci.checks.ci.enforce.yml/badge.svg)](https://github.com/nekoos/laravel-seed-drain/actions/workflows/ci.checks.ci.enforce.yml)

**Idiomas:** [English](README.md) | Español

Ejecución incremental de seeders alineada con migraciones.

`artisan migrate --seed` es útil para el bootstrap inicial, pero se queda corto en automatizaciones continuas:

- Las migraciones tienen control incremental nativo.
- Los seeders no tienen ese mismo control por defecto.
- En despliegues repetidos, `db:seed` puede ser difícil de acotar al momento correcto.

`laravel-seed-drain` simplifica este flujo con una cola temporal y explícita de seeders.
Por defecto, no requiere tablas adicionales.
Opcionalmente, puede persistir el estado en una tabla dedicada.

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

## Instalación

Instala el paquete vía Composer:

```bash
composer require nekoos/laravel-seed-drain:^1.0
```

## Configuración

Publica los archivos del paquete cuando necesites personalizarlos:

```bash
# Publicar configuración
php artisan vendor:publish --tag=seed-drain-config

# Publicar migraciones del paquete (incluye seed_drain_queues)
php artisan vendor:publish --tag=seed-drain-migrations
```

Ejecuta migraciones:

```bash
php artisan migrate
```

Para guías de contribución y desarrollo local, revisa `CONTRIBUTING.md`.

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
- `--dedupe` (fallback opcional: compacta duplicados antes de drenar)
- `--no-lock` (desactiva lock de ejecución para esta corrida)
- `--lock-store=...` (store de cache usado por el lock)
- `--lock-seconds=...` (TTL del lock)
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

# Usar lock en un store de cache específico
php artisan seed:drain --queue=core --lock-store=database --lock-seconds=600 --force

# Desactivar lock explícitamente
php artisan seed:drain --queue=core --no-lock --force
```

## Comando `seed:drain:doctor`

Usa el diagnóstico para validar store activo, lock y estado de colas:

```bash
# Inspeccionar selección de colas por defecto
php artisan seed:drain:doctor

# Inspeccionar un conjunto específico de colas
php artisan seed:drain:doctor --queue=core --queue=demo
```

## Eventos y Skip Condicional

El paquete dispara eventos durante la ejecución del drenado:

- `NekoOs\LaravelSeedDrain\Events\SeedDrainStarting`
- `NekoOs\LaravelSeedDrain\Events\SeederRunning`
- `NekoOs\LaravelSeedDrain\Events\SeederSkipped`
- `NekoOs\LaravelSeedDrain\Events\SeederSucceeded`
- `NekoOs\LaravelSeedDrain\Events\SeederFailed`
- `NekoOs\LaravelSeedDrain\Events\SeedDrainFinished`

Puedes saltar un seeder de forma condicional desde un listener:

```php
use NekoOs\LaravelSeedDrain\Events\SeederRunning;

Event::listen(SeederRunning::class, function (SeederRunning $event): void {
    if (app()->environment('production') && str_contains($event->seeder, 'Demo')) {
        $event->skip();
    }
});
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
- Usa `--dedupe` solo como herramienta de contingencia, no como flujo por defecto.
- Usa `--dry-run` en CI cuando necesites auditar antes de ejecutar.

## Persistencia de la Cola

- `SEED_DRAIN_STORE=cache` usa cache de Laravel (por defecto).
- `SEED_DRAIN_STORE=file` persiste la cola en un archivo.
- `SEED_DRAIN_STORE=database` persiste la cola en una tabla de base de datos.
- En despliegues donde la cache puede reiniciarse, prefiere `file` o un backend de cache persistente.
- Configura la ruta con `SEED_DRAIN_FILE_PATH` (idealmente en una ruta persistente/compartida).

Cuando usas `SEED_DRAIN_STORE=cache`, la persistencia depende del store de cache seleccionado:

- Redis: usa `SEED_DRAIN_CACHE_STORE=redis` (o el nombre de tu store basado en Redis).
- Tabla `cache` en base de datos: usa `SEED_DRAIN_CACHE_STORE=database`.
- Cualquier store de cache custom de Laravel: usa `SEED_DRAIN_CACHE_STORE` con ese nombre.

Cuando usas `SEED_DRAIN_STORE=database`:

- La tabla por defecto es `seed_drain_queues`.
- Puedes cambiar la tabla con `SEED_DRAIN_DB_TABLE`.
- Puedes cambiar la conexión con `SEED_DRAIN_DB_CONNECTION`.
- Puedes cambiar la clave lógica con `SEED_DRAIN_DB_KEY`.
- El paquete incluye una migración para esta tabla y la carga automáticamente.
- El store de base de datos también crea la tabla de forma lazy si aún no existe.

También puedes tener persistencia totalmente custom enlazando tu propia implementación
de `NekoOs\LaravelSeedDrain\Core\Contracts\QueueStoreInterface` en el contenedor.

## Estado

Este README define el contrato objetivo y la dirección de la API del paquete.
