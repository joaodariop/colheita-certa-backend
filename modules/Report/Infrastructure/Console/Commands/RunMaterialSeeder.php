<?php

namespace Modules\Report\Infrastructure\Console\Commands;

use Illuminate\Console\Command;
use Modules\Report\Category;
use Modules\Report\Material;
use Modules\Report\Supplier;

class RunMaterialSeeder extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'report:run-material-seeder';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run the material seeder from json file';

    public function handle()
    {
        $storage = \Storage::disk('public');
        // $path = 'SEMENTES_2025_01_01_PLAN_CultivareseEspciesRegistradas.json';
        $path = 'products.json';

        if (!$storage->exists($path)) {
            return;
        }

        $json = $storage->get($path);
        $data = json_decode($json, true);

        $supplierIds = Supplier::pluck('id')->toArray();
        $category = Category::firstWhere('name', 'Sementes');

        $materials = [];

        foreach ($data as $item) {
            $materials[] = [
                'category_id' => $category->id,
                'supplier_id' => Supplier::firstOrCreate(['name' => $item['EMPRESA']])->id,
                'name' => $item['NOME COMERCIAL'],
                'species' => null,
                'common_name' => $item['CATEGORIA'],
                'sack_weight' => 60,
            ];
        }

        $suppliers = array_unique(array_column($data, 'EMPRESA'));
        $suppliers = array_map(function ($name) {
            return [
                'name' => $name,
            ];
        }, $suppliers);

        \DB::transaction(function () use ($materials, $suppliers) {
            foreach ($materials as $material) {
                Material::create($material);
            }
        });

        $this->info('Material seeder ran successfully');
    }

}
