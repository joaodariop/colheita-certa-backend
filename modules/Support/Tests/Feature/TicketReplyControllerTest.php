<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Support\Department;
use Modules\Support\Infrastructure\Database\Seeders\DepartmentSeeder;
use Modules\Support\Infrastructure\Database\Seeders\ReplySeeder;
use Modules\Support\Ticket;
use Modules\User\User;
use function Pest\Laravel\{actingAs, assertSoftDeleted, getJson, postJson, putJson, deleteJson};

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DepartmentSeeder::class);
    $this->seed(ReplySeeder::class);
});

it('can list replies', function () {
    $ticket = Ticket::factory()->create([
        'user_id' => User::factory()->create()->id,
        'department_id' => Department::first()->id,
    ]);

    $replyCount = fake()->numberBetween(1, 3);
    for ($i = 0; $i < $replyCount; $i++) {
        $ticket->replies()->create([
            'user_id' => User::factory()->create()->id,
            'message' => fake()->sentence,
        ]);
    }

    actingAs(User::factory()->create(), 'sanctum')
        ->getJson(route('support.tickets.replies.index', $ticket->id))
        ->assertOk()
        ->assertJsonCount($replyCount, 'data');
});

it('can create a reply', function () {
    $ticket = Ticket::factory()->create([
        'user_id' => User::factory()->create()->id,
        'department_id' => Department::first()->id,
    ]);

    actingAs(User::factory()->create(), 'sanctum')
        ->postJson(route('support.tickets.replies.store', $ticket->id), ['message' => 'Reply message'])
        ->assertCreated()
        ->assertJsonFragment(['message' => 'Reply message']);
});

it('can show a reply', function () {
    $ticket = Ticket::factory()->create([
        'user_id' => User::factory()->create()->id,
        'department_id' => Department::first()->id,
    ]);

    $reply = $ticket->replies()->create([
        'user_id' => User::factory()->create()->id,
        'message' => 'Reply message',
    ]);

    actingAs(User::factory()->create(), 'sanctum')
        ->getJson(route('support.replies.show', $reply->id))
        ->assertOk()
        ->assertJsonFragment(['message' => 'Reply message']);
});

it('can update a reply', function () {
    $ticket = Ticket::factory()->create([
        'user_id' => User::factory()->create()->id,
        'department_id' => Department::first()->id,
    ]);

    $reply = $ticket->replies()->create([
        'user_id' => User::factory()->create()->id,
        'message' => 'Reply message',
    ]);

    actingAs($reply->user, 'sanctum')
        ->putJson(route('support.replies.update', $reply->id), ['message' => 'Updated reply message'])
        ->assertOk()
        ->assertJsonFragment(['message' => 'Updated reply message']);
});

it('can delete a reply', function () {
    $ticket = Ticket::factory()->create([
        'user_id' => User::factory()->create()->id,
        'department_id' => Department::first()->id,
    ]);

    $reply = $ticket->replies()->create([
        'user_id' => User::factory()->create()->id,
        'message' => 'Reply message',
    ]);

    actingAs($reply->user, 'sanctum')
        ->deleteJson(route('support.replies.destroy', $reply->id))
        ->assertNoContent();

    assertSoftDeleted('support_replies', ['id' => $reply->id]);
});
