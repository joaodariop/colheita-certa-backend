<?php

namespace Modules\Support\Infrastructure\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Support\Ticket;

class TicketSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Ticket::factory()
            ->count(10)
            ->create();
    }
}
