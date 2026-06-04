<?php

namespace Modules\Report\Infrastructure\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Report\Supplier;

class SupplierSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $suppliers = [
            'Bayer',
            'Syngenta',
            'Corteva',
            'FMC',
            'Adama',
            'Nufarm',
            'UPL',
        ];

        foreach ($suppliers as $supplier) {
            Supplier::create([
                'name' => $supplier,
            ]);
        }
    }
}
