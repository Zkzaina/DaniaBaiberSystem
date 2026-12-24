<?php

namespace Database\Factories;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An active supplier with a fake 962 76… number (never a real one); withoutPhone() leaves both numbers empty.
 *
 * @extends Factory<Supplier>
 */
class SupplierFactory extends Factory
{
    protected $model = Supplier::class;

    private static int $seq = 0;

    public function definition(): array
    {
        $phone = sprintf('96276%07d', ++self::$seq);

        return [
            'name' => 'مورد '.self::$seq.' '.fake()->lastName(),
            'supplies' => null,
            'phone' => $phone,
            'whatsapp' => $phone,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    public function withoutPhone(): static
    {
        return $this->state(['phone' => null, 'whatsapp' => null]);
    }
}
