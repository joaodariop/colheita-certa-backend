<?php

namespace Modules\Support\Infrastructure\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Support\Department;

class DepartmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $departments = [
            'Vendas',
            'Suporte',
            'Faturamento',
            'Técnico',
        ];

        foreach ($departments as $department) {
            Department::create([
                'name' => $department,
            ]);
        }
    }
}
