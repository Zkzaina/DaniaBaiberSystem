<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Package;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

/**
 * A package. withItems() adds its lines (rows of the catalogue and stock with a quantity), withPrices() its branch
 * prices.
 *
 * @extends Factory<Package>
 */
class PackageFactory extends Factory
{
    protected $model = Package::class;

    public function definition(): array
    {
        return [
            'name' => 'باقة '.fake()->unique()->numberBetween(1, 99999),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    /** @param list<array{0: Model, 1?: int}> $items [row, qty] in order */
    public function withItems(array $items): static
    {
        return $this->afterCreating(function (Package $p) use ($items) {
            $types = array_flip(array_map(fn ($t) => $t[1], Package::ITEM_TYPES));
            $p->saveItems(array_map(fn ($i) => [$types[$i[0]::class], $i[0]->id, $i[1] ?? 1], $items));
        });
    }

    /** @param array<int, int>|int $prices branch id => fils, or one price for every active branch */
    public function withPrices(array|int $prices = 500_000): static
    {
        return $this->afterCreating(function (Package $p) use ($prices) {
            $map = is_array($prices) ? $prices : Branch::where('is_active', true)->pluck('id')->mapWithKeys(fn ($id) => [$id => $prices])->all();
            foreach ($map as $branchId => $fils) {
                $p->prices()->create(['branch_id' => $branchId, 'price_fils' => $fils]);
            }
        });
    }
}
