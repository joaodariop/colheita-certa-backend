<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Support\Department;
use Modules\Support\Infrastructure\Database\Seeders\DepartmentSeeder;
use Modules\User\User;
use function Pest\Laravel\{actingAs, assertSoftDeleted, deleteJson, getJson, postJson, putJson};

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DepartmentSeeder::class);
});

it('can list departments', function () {
    actingAs(User::factory()->create(), 'sanctum')
        ->getJson(route('support.departments.index'))
        ->assertOk()
        ->assertJsonCount(4, 'data');
});

it('can filter departments by name', function () {
    actingAs(User::factory()->create(), 'sanctum')
        ->getJson(route('support.departments.index', ['filter[search]' => 'Vendas']))
        ->assertOk()
        ->assertJsonFragment(['name' => 'Vendas'])
        ->assertJsonMissing(['name' => 'Suporte']);
});

it('can create a department', function () {
    $departmentData = ['name' => 'New Department'];

    actingAs(User::factory()->create(), 'sanctum')
        ->postJson(route('support.departments.store'), $departmentData)
        ->assertCreated()
        ->assertJsonFragment(['name' => 'New Department']);
});

it('can show a single department', function () {
    $department = Department::first();

    actingAs(User::factory()->create(), 'sanctum')
        ->getJson(route('support.departments.show', $department->id))
        ->assertOk()
        ->assertJsonFragment(['name' => $department->name]);
});

it('can update a department', function () {
    $department = Department::first();
    $updatedData = ['name' => 'Updated Department'];

    actingAs(User::factory()->create(), 'sanctum')
        ->putJson(route('support.departments.update', $department->id), $updatedData)
        ->assertOk()
        ->assertJsonFragment(['name' => 'Updated Department']);
});

it('can delete a department', function () {
    $department = Department::first();

    actingAs(User::factory()->create(), 'sanctum')
        ->deleteJson(route('support.departments.destroy', $department->id))
        ->assertNoContent();

    assertSoftDeleted('support_departments', ['id' => $department->id]);
});

it('cannot create a department with invalid data', function () {
    $invalidData = ['name' => ''];

    actingAs(User::factory()->create(), 'sanctum')
        ->postJson(route('support.departments.store'), $invalidData)
        ->assertStatus(422)
        ->assertJsonValidationErrors(['name']);
});

it('cannot update a department with invalid data', function () {
    $department = Department::first();
    $invalidData = ['name' => str_repeat('a', 61)]; // max:60

    actingAs(User::factory()->create(), 'sanctum')
        ->putJson(route('support.departments.update', $department->id), $invalidData)
        ->assertStatus(422)
        ->assertJsonValidationErrors(['name']);
});

it('cannot create, update, or delete department without authentication', function () {
    postJson(route('support.departments.store'), ['name' => 'Unauthorized Department'])
        ->assertStatus(401);

    $department = Department::first();
    putJson(route('support.departments.update', $department->id), ['name' => 'Unauthorized Update'])
        ->assertStatus(401);

    deleteJson(route('support.departments.destroy', $department->id))
        ->assertStatus(401);
});
