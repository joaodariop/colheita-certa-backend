<?php

namespace Modules\Report\Infrastructure\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Report\Category;
use Modules\Report\Material;
use Modules\Report\Supplier;

class MaterialSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->isLocal()) {
            Material::factory()
                ->count(10)
                ->create();
        } else {
            $storage = \Storage::disk('public');
            $path = 'SEMENTES_2025_01_01_PLAN_CultivareseEspciesRegistradas.json';

            if (!$storage->exists($path)) {
                return;
            }

            $json = $storage->get($path);
            $data = json_decode($json, true);

            $supplierIds = Supplier::pluck('id')->toArray();
            $category = Category::firstWhere('name', 'Sementes');

            \DB::transaction(function () use ($data, $supplierIds, $category) {
                foreach ($data as $item) {
                    Material::create([
                        'category_id' => $category->id,
                        'supplier_id' => fake()->randomElement($supplierIds),
                        'name' => $item['DENOMINAÇÃO'],
                        'species' => $item['ESPÉCIE'],
                        'common_name' => $item['NOME COMUM'],
                        'sack_weight' => fake()->randomFloat(2, 0, 100),
                    ]);
                }
            });
        }
    }
}
