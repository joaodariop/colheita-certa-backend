<?php

namespace Modules\Report\Infrastructure\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Report\Farm;
use Modules\Tenant\Tenant;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\Modules\Blog\PostCategory>
 */
class FarmFactory extends Factory
{
    protected $model = Farm::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->word,
            'owner' => $this->faker->name,
            'technician' => $this->faker->name,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Farm $farm) {
            $tenant = Tenant::inRandomOrder()->first();
            if ($tenant) {
                $farm->farmTenants()->create([
                    'tenant_id' => $tenant->id,
                ]);
            }
        });
    }
}
