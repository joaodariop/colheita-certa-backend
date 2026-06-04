<?php

namespace Modules\Report\Infrastructure\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Report\Enums\AreaUnitEnum;
use Modules\Report\Material;
use Modules\Report\ReportLine;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Model>
 */
class ReportLineFactory extends Factory
{
    protected $model = ReportLine::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'width' => $this->faker->randomFloat(2, 0, 100),
            'height' => $this->faker->randomFloat(2, 0, 100),
            'area' => $this->faker->randomFloat(2, 0, 100),
            'area_unit' => $this->faker->randomElement(AreaUnitEnum::cases()),
            'weight' => $this->faker->randomFloat(2, 0, 100),
            'humidity' => 14,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (ReportLine $line) {
            $line->material_id = $this->faker->randomElement(Material::pluck('id')->toArray());
        });
    }
}
