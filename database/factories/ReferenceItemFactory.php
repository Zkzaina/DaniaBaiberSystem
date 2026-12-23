<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Base of the SET-04 list factories (US-009): an active item at the end of its list.
 * States: inactive().
 */
abstract class ReferenceItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'عنصر '.$this->faker->unique()->numberBetween(1, 999_999),
            'sort' => fn () => $this->model::nextSort(),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
