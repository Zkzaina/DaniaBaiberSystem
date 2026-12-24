<?php

namespace Database\Factories;

use App\Enums\ProductKind;
use App\Models\Branch;
use App\Models\Product;
use App\Models\StockLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An active ready product in «المستودع» with 10 pieces at 2 JOD average cost; madeToOrder() has a lead time
 * and no stock; withPrices() adds branch prices.
 *
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'name' => 'منتج '.fake()->unique()->numberBetween(1, 99999),
            'kind' => ProductKind::Ready,
            'location_id' => fn () => StockLocation::warehouse()->id,
            'quantity' => 10,
            'opening_cost_fils' => 2_000,
            'avg_cost_fils' => 2_000,
            'is_active' => true,
        ];
    }

    public function madeToOrder(?int $leadDays = 7): static
    {
        return $this->state(['kind' => ProductKind::MadeToOrder, 'quantity' => 0, 'lead_days' => $leadDays]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    /** @param array<int, int>|int $prices branch id => fils, or one price for every active branch */
    public function withPrices(array|int $prices = 10_000): static
    {
        return $this->afterCreating(function (Product $p) use ($prices) {
            $map = is_array($prices) ? $prices : Branch::where('is_active', true)->pluck('id')->mapWithKeys(fn ($id) => [$id => $prices])->all();
            foreach ($map as $branchId => $fils) {
                $p->prices()->create(['branch_id' => $branchId, 'price_fils' => $fils]);
            }
        });
    }
}
