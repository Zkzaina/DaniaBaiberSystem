<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A customer with a fake 962 78… number (never a real one); WhatsApp equals the phone (BR-100).
 *
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    private static int $seq = 0;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => sprintf('96278%07d', ++self::$seq),
            'whatsapp' => fn (array $a) => $a['phone'],
        ];
    }

    /** A customer known by name only (A-60). */
    public function withoutPhone(): static
    {
        return $this->state(['phone' => null, 'whatsapp' => null]);
    }
}
