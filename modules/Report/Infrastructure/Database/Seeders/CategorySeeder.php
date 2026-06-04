<?php

namespace Modules\Report\Infrastructure\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Report\Category;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            ['name' => 'Sementes'],
            ['name' => 'Adubos'],
            ['name' => 'Herbicida'],
            ['name' => 'Fungicida'],
            ['name' => 'Fertilizantes'],
            ['name' => 'Inoculantes'],
            ['name' => 'Corretivos'],

        ];

        collect($data)->each(function (array $dataCategory) {
            Category::firstOrCreate(['name' => $dataCategory['name']], $dataCategory);
        });

        // Category::factory()->count(10 - count($data))->create();
    }
}
