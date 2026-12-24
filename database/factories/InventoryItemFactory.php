<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\InventoryItem;
use App\Models\StockLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An active rental item in «المستودع» with 10 pieces. withPrices() gives every active branch a price (default 10 د.أ).
 *
 * @extends Factory<InventoryItem>
 */
class InventoryItemFactory extends Factory
{
    protected $model = InventoryItem::class;

    public function definition(): array
    {
        return [
            'name' => 'غرض '.fake()->unique()->numberBetween(1, 99999),
            'location_id' => fn () => StockLocation::warehouse()->id,
            'quantity' => 10,
            'is_rentable' => true,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    /** @param array<int, int>|int $prices branch id => fils, or one price for every active branch */
    public function withPrices(array|int $prices = 10_000): static
    {
        return $this->afterCreating(function (InventoryItem $i) use ($prices) {
            $map = is_array($prices) ? $prices : Branch::where('is_active', true)->pluck('id')->mapWithKeys(fn ($id) => [$id => $prices])->all();
            foreach ($map as $branchId => $fils) {
                $i->prices()->create(['branch_id' => $branchId, 'price_fils' => $fils]);
            }
        });
    }
}
