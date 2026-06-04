<?php

namespace Modules\Support\Infrastructure\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Support\Ticket;
use Modules\User\User;

class ReplySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $randomUserId = User::inRandomOrder()->value('id');

        Ticket::whereDoesntHave('replies')->each(function (Ticket $ticket) use ($randomUserId) {
            $replyCount = fake()->numberBetween(1, 3);

            for ($i = 0; $i < $replyCount; $i++) {
                $ticket->replies()->create([
                    'user_id' => fake()->randomElement([$ticket->user_id, $randomUserId]),
                    'message' => fake()->sentence,
                ]);
            }
        });
    }
}
