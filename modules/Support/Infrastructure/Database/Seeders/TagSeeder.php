<?php

namespace Modules\Support\Infrastructure\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Support\Tag;

class TagSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Tag::factory()->count(10)->create();
    }
}
