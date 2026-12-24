<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Kosha;
use App\Models\StockLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An active kosha in «المستودع» with no option groups; withGroups() adds groups and options, withPrices() branch
 * prices.
 *
 * @extends Factory<Kosha>
 */
class KoshaFactory extends Factory
{
    protected $model = Kosha::class;

    public function definition(): array
    {
        return [
            'name' => 'كوشة '.fake()->unique()->numberBetween(1, 99999),
            'location_id' => fn () => StockLocation::warehouse()->id,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    /** @param array<string, list<string>> $groups group name => options, in order */
    public function withGroups(array $groups = ['الثيمة' => ['تراثي', 'عصري'], 'الألوان' => ['أبيض وذهبي'], 'الورد' => ['ورد أبيض']]): static
    {
        return $this->afterCreating(fn (Kosha $k) => $k->saveGroups(array_map(null, array_keys($groups), array_values($groups))));
    }

    /** @param array<int, int>|int $prices branch id => fils, or one price for every active branch */
    public function withPrices(array|int $prices = 100_000): static
    {
        return $this->afterCreating(function (Kosha $k) use ($prices) {
            $map = is_array($prices) ? $prices : Branch::where('is_active', true)->pluck('id')->mapWithKeys(fn ($id) => [$id => $prices])->all();
            foreach ($map as $branchId => $fils) {
                $k->prices()->create(['branch_id' => $branchId, 'price_fils' => $fils]);
            }
        });
    }
}
