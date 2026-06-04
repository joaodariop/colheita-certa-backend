<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Support\Department;
use Modules\Support\Enums\TicketPriorityEnum;
use Modules\Support\Enums\TicketStatusEnum;
use Modules\Support\Infrastructure\Database\Seeders\DepartmentSeeder;
use Modules\Support\Ticket;
use Modules\User\User;
use function Pest\Laravel\{actingAs, assertSoftDeleted, getJson, postJson, putJson, deleteJson};

uses(RefreshDatabase::class);

dataset('relationships', [
    'user',
    'department',
    'replies',
    'statuses',
    'status',
    'tags',
]);

dataset('priorities', [
    TicketPriorityEnum::LOW->value,
    TicketPriorityEnum::LOW->toString(),
    TicketPriorityEnum::MEDIUM->value,
    TicketPriorityEnum::MEDIUM->toString(),
    TicketPriorityEnum::HIGH->value,
    TicketPriorityEnum::HIGH->toString(),
]);

beforeEach(function () {
    $this->seed(DepartmentSeeder::class);
});

it('can list tickets', function () {
    Ticket::factory()->count(5)->create([
        'user_id' => User::factory()->create()->id,
        'department_id' => Department::first()->id,
    ]);

    actingAs(User::factory()->create(), 'sanctum')
        ->getJson(route('support.tickets.index'))
        ->assertOk()
        ->assertJsonCount(5, 'data');
});

it('can create a ticket', function ($priority) {
    $user = User::factory()->create();

    $ticketData = [
        'subject' => 'New Ticket',
        'message' => 'Ticket message',
        'priority' => $priority,
        'department_id' => Department::first()->id,
    ];

    actingAs($user, 'sanctum')
        ->postJson(route('support.tickets.store'), $ticketData)
        ->assertCreated()
        ->assertJsonFragment(['subject' => 'New Ticket'])
        ->assertJsonFragment(['status' => TicketStatusEnum::OPEN->value]);
})->with('priorities');

it('can show a ticket', function () {
    $ticket = Ticket::factory()->create([
        'user_id' => User::factory()->create()->id,
        'department_id' => Department::first()->id,
    ]);

    actingAs(User::factory()->create(), 'sanctum')
        ->getJson(route('support.tickets.show', $ticket->id))
        ->assertOk()
        ->assertJsonFragment(['id' => $ticket->id]);
});

it('can update a ticket', function () {
    $user = User::factory()->create();
    $ticket = Ticket::factory()->create([
        'user_id' => $user->id,
        'department_id' => Department::first()->id,
    ]);

    $ticketData = [
        'subject' => 'Updated Ticket',
        'message' => 'Updated message',
        'priority' => TicketPriorityEnum::MEDIUM->value,
    ];

    actingAs($user, 'sanctum')
        ->putJson(route('support.tickets.update', $ticket->id), $ticketData)
        ->assertOk()
        ->assertJsonFragment(['subject' => 'Updated Ticket'])
        ->assertJsonFragment(['priority' => TicketPriorityEnum::MEDIUM->toString()]);
});

it('can delete a ticket', function () {
    $ticket = Ticket::factory()->create([
        'user_id' => User::factory()->create()->id,
        'department_id' => Department::first()->id,
    ]);

    actingAs(User::factory()->create(), 'sanctum')
        ->deleteJson(route('support.tickets.destroy', $ticket->id))
        ->assertNoContent();

    assertSoftDeleted('support_tickets', ['id' => $ticket->id]);
});

it('can include relationships', function (string $relationship) {
    Ticket::factory()->create([
        'user_id' => User::factory()->create()->id,
        'department_id' => Department::first()->id,
    ]);

    actingAs(User::factory()->create(), 'sanctum')
        ->getJson(route('support.tickets.index', ['include' => $relationship]))
        ->assertOk()
        ->assertJsonStructure(['data' => [[$relationship]]]);
})->with('relationships');
