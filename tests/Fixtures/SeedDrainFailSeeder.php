<?php

namespace NekoOs\LaravelSeedDrain\Tests\Fixtures;

use Illuminate\Database\Seeder;
use RuntimeException;

class SeedDrainFailSeeder extends Seeder
{
    public function run(): void
    {
        throw new RuntimeException('seed-drain test failure');
    }
}
