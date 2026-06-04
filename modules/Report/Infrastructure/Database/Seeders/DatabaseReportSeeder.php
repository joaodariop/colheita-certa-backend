<?php

namespace Modules\Report\Infrastructure\Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseReportSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            //\Modules\Report\Infrastructure\Database\Seeders\FarmSeeder::class,
            \Modules\Report\Infrastructure\Database\Seeders\CategorySeeder::class,
//            \Modules\Report\Infrastructure\Database\Seeders\SupplierSeeder::class,
//            \Modules\Report\Infrastructure\Database\Seeders\MaterialSeeder::class,
            //\Modules\Report\Infrastructure\Database\Seeders\ReportSeeder::class,

        ]);
    }
}
