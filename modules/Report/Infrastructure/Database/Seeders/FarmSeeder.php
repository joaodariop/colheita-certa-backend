<?php

namespace Modules\Report\Infrastructure\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Report\Farm;

class FarmSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Farm::factory()
            ->count(10)
            ->create();
    }
}
