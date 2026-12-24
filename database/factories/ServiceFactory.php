<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An active service, not on the website. withPrices() gives every active branch a price (default 100 د.أ).
 *
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    protected $model = Service::class;

    public function definition(): array
    {
        return ['name' => 'خدمة '.fake()->unique()->numberBetween(1, 99999), 'is_active' => true];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    /** @param array<int, int>|int $prices branch id => fils, or one price for every active branch */
    public function withPrices(array|int $prices = 100_000): static
    {
        return $this->afterCreating(function (Service $s) use ($prices) {
            $map = is_array($prices) ? $prices : Branch::where('is_active', true)->pluck('id')->mapWithKeys(fn ($id) => [$id => $prices])->all();
            foreach ($map as $branchId => $fils) {
                $s->prices()->create(['branch_id' => $branchId, 'price_fils' => $fils]);
            }
        });
    }
}
