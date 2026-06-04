<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Support\Tag;
use Modules\User\User;
use function Pest\Laravel\{actingAs, assertSoftDeleted, deleteJson, getJson, postJson, putJson};

uses(RefreshDatabase::class);

it('can list tags', function () {
    Tag::factory()->count(5)->create();

    actingAs(User::factory()->create(), 'sanctum')
        ->getJson(route('support.tags.index'))
        ->assertOk()
        ->assertJsonCount(5, 'data');
});

it('can filter tags by name', function () {
    Tag::factory()->count(2)->sequence(
        ['name' => 'Laravel'],
        ['name' => 'Vue.js']
    )->create();

    actingAs(User::factory()->create(), 'sanctum')
        ->getJson(route('support.tags.index', ['filter[search]' => 'Laravel']))
        ->assertOk()
        ->assertJsonFragment(['name' => 'Laravel'])
        ->assertJsonMissing(['name' => 'Vue.js']);
});

it('can create a tag', function () {
    $tagData = ['name' => 'New Tag'];

    actingAs(User::factory()->create(), 'sanctum')
        ->postJson(route('support.tags.store'), $tagData)
        ->assertCreated()
        ->assertJsonFragment(['name' => 'New Tag']);
});

it('can show a single tag', function () {
    $tag = Tag::factory()->create();

    actingAs(User::factory()->create(), 'sanctum')
        ->getJson(route('support.tags.show', $tag->id))
        ->assertOk()
        ->assertJsonFragment(['name' => $tag->name]);
});

it('can update a tag', function () {
    $tag = Tag::factory()->create(['name' => 'Old Tag']);
    $updatedData = ['name' => 'Updated Tag'];

    actingAs(User::factory()->create(), 'sanctum')
        ->putJson(route('support.tags.update', $tag->id), $updatedData)
        ->assertOk()
        ->assertJsonFragment(['name' => 'Updated Tag']);
});

it('can delete a tag', function () {
    $tag = Tag::factory()->create();

    actingAs(User::factory()->create(), 'sanctum')
        ->deleteJson(route('support.tags.destroy', $tag->id))
        ->assertNoContent();

    assertSoftDeleted('support_tags', ['id' => $tag->id]);
});

it('cannot create a tag with invalid data', function () {
    $invalidData = ['name' => ''];

    actingAs(User::factory()->create(), 'sanctum')
        ->postJson(route('support.tags.store'), $invalidData)
        ->assertStatus(422)
        ->assertJsonValidationErrors(['name']);
});

it('cannot update a tag with invalid data', function () {
    $tag = Tag::factory()->create(['name' => 'Valid Tag']);
    $invalidData = ['name' => str_repeat('a', 61)]; // max:60

    actingAs(User::factory()->create(), 'sanctum')
        ->putJson(route('support.tags.update', $tag->id), $invalidData)
        ->assertStatus(422)
        ->assertJsonValidationErrors(['name']);
});

it('cannot create, update, or delete tag without authentication', function () {
    postJson(route('support.tags.store'), ['name' => 'Unauthorized Tag'])
        ->assertStatus(401);

    $tag = Tag::factory()->create(['name' => 'Test Tag']);
    putJson(route('support.tags.update', $tag->id), ['name' => 'Unauthorized Update'])
        ->assertStatus(401);

    deleteJson(route('support.tags.destroy', $tag->id))
        ->assertStatus(401);
});

it('can paginate tags', function () {
    Tag::factory()->count(25)->create();

    actingAs(User::factory()->create(), 'sanctum')
        ->getJson(route('support.tags.index', ['page' => 1]))
        ->assertOk()
        ->assertJsonPath('meta.total', 25)
        ->assertJsonPath('meta.per_page', 15);

    actingAs(User::factory()->create(), 'sanctum')
        ->getJson(route('support.tags.index', ['page' => 2]))
        ->assertOk()
        ->assertJsonPath('meta.current_page', 2)
        ->assertJsonCount(10, 'data');
});
