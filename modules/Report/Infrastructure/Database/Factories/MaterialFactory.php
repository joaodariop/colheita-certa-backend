<?php

namespace Modules\Report\Infrastructure\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Report\Category;
use Modules\Report\Material;
use Modules\Report\Supplier;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Model>
 */
class MaterialFactory extends Factory
{
    protected $model = Material::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->name,
            'sack_weight' => $this->faker->randomFloat(2, 0, 100),
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Material $material) {
            $categoryIds = Category::pluck('id')->toArray();
            $supplierIds = Supplier::pluck('id')->toArray();

            $material->category_id = $this->faker->randomElement($categoryIds);
            $material->supplier_id = $this->faker->randomElement($supplierIds);
        });
    }
}
