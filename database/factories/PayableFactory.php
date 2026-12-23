<?php

namespace Database\Factories;

use App\Enums\PayableStatus;
use App\Enums\PayableType;
use App\Models\Booking;
use App\Models\Payable;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A due standalone expense by default. States: externalPayment(), userAssignment(), paid(), cancelled().
 * Freelancer, supplier and purchase payables get their states with US-021, US-031 and US-033.
 *
 * @extends Factory<Payable>
 */
class PayableFactory extends Factory
{
    protected $model = Payable::class;

    public function definition(): array
    {
        return [
            'type' => PayableType::Standalone,
            'description' => 'مصروف تجريبي',
            'amount_fils' => 40_000,
            'paid_fils' => 0,
            'due_date' => now()->addDays(10)->toDateString(),
            'status' => PayableStatus::Due,
        ];
    }

    /** An external payment on a booking (BR-083), due on the event date. */
    public function externalPayment(): static
    {
        return $this->state([
            'type' => PayableType::ExternalPayment,
            'booking_id' => Booking::factory(),
            'description' => 'دفعة خارجية',
        ]);
    }

    /** The fee of an internal user in a booking team (A-39). */
    public function userAssignment(): static
    {
        return $this->state([
            'type' => PayableType::UserAssignment,
            'booking_id' => Booking::factory(),
            'user_id' => User::factory(),
            'description' => null,
        ]);
    }

    public function paid(): static
    {
        return $this->state(fn (array $a) => ['paid_fils' => $a['amount_fils'], 'status' => PayableStatus::Paid]);
    }

    public function cancelled(): static
    {
        return $this->state([
            'status' => PayableStatus::Cancelled,
            'cancel_reason' => 'سبب تجريبي',
            'cancelled_by' => User::factory(),
            'cancelled_at' => now(),
        ]);
    }
}
