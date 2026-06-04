<?php

namespace Modules\Report\Infrastructure\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Report\Category;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\Modules\Blog\PostCategory>
 */
class CategoryFactory extends Factory
{
    protected $model = Category::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // '_id' => $this->faker->uuid,
            'name' => $this->faker->unique()->word,
        ];
    }
}
