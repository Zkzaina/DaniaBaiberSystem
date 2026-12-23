<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\TransactionDirection;
use App\Enums\TransactionStatus;
use App\Models\Booking;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * A pending cash revenue entry by default. States: out(), forBooking(), confirmed(), cancelled().
 * Numbers are fake (TX-9…): the real format and generator come with US-035.
 *
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    private static int $seq = 0;

    public function definition(): array
    {
        return [
            'number' => sprintf('TX-9%05d', ++self::$seq),
            'direction' => TransactionDirection::In,
            'kind' => 'standalone',
            'method' => PaymentMethod::Cash,
            'amount_fils' => 100_000,
            'branch_id' => fn () => BookingFactory::branchId(),
            'tx_at' => now(),
            'box_date' => fn (array $a) => Carbon::parse($a['tx_at'])->toDateString(),
            'status' => TransactionStatus::Pending,
            'created_by' => User::factory(),
        ];
    }

    public function out(): static
    {
        return $this->state(['direction' => TransactionDirection::Out]);
    }

    public function forBooking(Booking $booking): static
    {
        return $this->state(['booking_id' => $booking->id, 'branch_id' => $booking->branch_id]);
    }

    public function confirmed(): static
    {
        return $this->state(fn (array $a) => [
            'status' => TransactionStatus::Confirmed,
            'confirmed_by' => $a['created_by'],
            'confirmed_at' => now(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $a) => [
            'status' => TransactionStatus::Cancelled,
            'cancelled_by' => $a['created_by'],
            'cancelled_at' => now(),
            'cancel_reason' => 'سبب تجريبي',
        ]);
    }
}
