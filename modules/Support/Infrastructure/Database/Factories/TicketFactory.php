<?php

namespace Modules\Support\Infrastructure\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Support\Department;
use Modules\Support\Enums\TicketPriorityEnum;
use Modules\Support\Enums\TicketStatusEnum;
use Modules\Support\Tag;
use Modules\Support\Ticket;
use Modules\User\User;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\Modules\Support\Ticket>
 */
class TicketFactory extends Factory
{
    protected $model = Ticket::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'subject' => $this->faker->sentence,
            'message' => $this->faker->paragraph,
            'priority' => $this->faker->randomElement(TicketPriorityEnum::cases()),
        ];
    }

    public function configure(): static
    {
        return $this
            ->afterMaking(function (Ticket $ticket) {
                $ticket->user_id = User::inRandomOrder()->value('id');
                $ticket->department_id = Department::inRandomOrder()->value('id');
            })
            ->afterCreating(function (Ticket $ticket) {
                // statuses
                collect(TicketStatusEnum::cases())
                    ->shuffle()
                    ->each(fn($status) => $ticket->statuses()->create(compact('status')));

                // tags
                $tagCount = $this->faker->numberBetween(1, 3);
                $tags = Tag::inRandomOrder()->take($tagCount)->pluck('id');
                $ticket->tags()->attach($tags);
            });
    }
}
