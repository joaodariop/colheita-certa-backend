<?php

namespace Modules\Report\Infrastructure\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Modules\Report\Category;
use Modules\Report\Farm;
use Modules\Report\Report;
use Modules\Tenant\Tenant;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Model>
 */
class ReportFactory extends Factory
{
    protected $model = Report::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $plantingDate = $this->faker->dateTimeBetween('-1 year', 'now');
        $harvestDate = Carbon::instance($plantingDate)->addDays(rand(1, 365));

        return [
            'planting_date' => $plantingDate->format('Y-m-d'),
            'harvest_date' => $harvestDate->format('Y-m-d'),
            'fertilization' => $this->faker->sentence,
        ];
    }

    public function configure(): static
    {
        return $this
            ->afterMaking(function (Report $report) {
                $tenantIds = Tenant::pluck('id')->toArray();
                $report->tenant_id = $tenantIds ? $this->faker->randomElement($tenantIds) : null;
                $farmIds = Farm::pluck('id')->toArray();
                $report->farm_id = $farmIds ? $this->faker->randomElement($farmIds) : Farm::factory()->create()->id;
                $categoryIds = Category::pluck('id')->toArray();
                $report->category_id = $categoryIds ? $this->faker->randomElement($categoryIds) : Category::factory()->create()->id;
            })
            ->afterCreating(function(Report $report) {
                // Attach lines
                $lineCount = $this->faker->numberBetween(1, 3);
                $report->lines()->createMany(
                    ReportLineFactory::times($lineCount)->make()->toArray()
                );
            });
    }
}
