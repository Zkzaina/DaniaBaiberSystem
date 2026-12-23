<?php

namespace Database\Factories;

use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A cash deposit on a booking, into the booking's branch box, with its pending revenue entry (A-104).
 *
 * @extends Factory<BookingPayment>
 */
class BookingPaymentFactory extends Factory
{
    protected $model = BookingPayment::class;

    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'branch_id' => fn (array $a) => Booking::findOrFail($a['booking_id'])->branch_id,
            'kind' => PaymentKind::Deposit,
            'method' => PaymentMethod::Cash,
            'amount_fils' => 100_000,
            'paid_at' => now(),
            'received_by' => User::factory(),
            'transaction_id' => fn (array $a) => Transaction::factory()->create([
                'kind' => $a['kind'] instanceof PaymentKind ? $a['kind']->value : $a['kind'],
                'method' => $a['method'],
                'amount_fils' => $a['amount_fils'],
                'branch_id' => $a['branch_id'],
                'booking_id' => $a['booking_id'],
                'tx_at' => $a['paid_at'],
                'created_by' => $a['received_by'],
            ])->id,
        ];
    }

    public function kind(PaymentKind $kind): static
    {
        return $this->state(['kind' => $kind]);
    }

    public function method(PaymentMethod $method): static
    {
        return $this->state(['method' => $method]);
    }
}
