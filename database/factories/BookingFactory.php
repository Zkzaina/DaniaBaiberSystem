<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A confirmed event booking by default. States: event(), rental(), henna(), sale(), draft(), status().
 * Numbers are fake (DB-2026-9…) and never touch booking_number_counters: US-030 writes the real generator.
 *
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    protected $model = Booking::class;

    private static int $seq = 0;

    public function definition(): array
    {
        $creator = fn () => User::factory()->create()->id;
        $start = now()->addDays(10)->setTime(19, 0);

        return [
            'number' => sprintf('DB-2026-9%03d', ++self::$seq),
            'type' => BookingType::Event,
            'status' => BookingStatus::Confirmed,
            'branch_id' => fn () => self::branchId(),
            'customer_id' => Customer::factory(),
            'event_date' => $start->toDateString(),
            'starts_at' => $start,
            'ends_at' => $start->copy()->addHours(3),
            'venue' => 'قاعة تجريبية',
            'final_price_fils' => 500_000,
            'created_by' => $creator,
            'responsible_user_id' => fn (array $a) => $a['created_by'],
        ];
    }

    /** The first branch, or فرع السوق when the test has none yet. */
    public static function branchId(): int
    {
        return Branch::query()->value('id') ?? Branch::create(['name' => 'فرع السوق', 'sort' => 1])->id;
    }

    public function status(string|BookingStatus $status): static
    {
        return $this->state(['status' => $status]);
    }

    public function draft(): static
    {
        return $this->status(BookingStatus::Draft);
    }

    public function event(): static
    {
        return $this->state(['type' => BookingType::Event]);
    }

    /** Equipment rental: pickup and return instead of an event time and venue (BKG-05). */
    public function rental(): static
    {
        return $this->state(function () {
            $pickup = now()->addDays(5)->setTime(12, 0);

            return [
                'type' => BookingType::Rental,
                'starts_at' => $pickup,
                'ends_at' => null,
                'venue' => null,
                'delivery_at' => $pickup,
                'return_at' => $pickup->copy()->addDays(2),
                'final_price_fils' => 60_000,
            ];
        });
    }

    /** A henna drawing (BKG-04): short, no venue; the customer is optional (BR-022). */
    public function henna(): static
    {
        return $this->state(function () {
            $start = now()->addDays(2)->setTime(17, 0);

            return [
                'type' => BookingType::Henna,
                'event_date' => $start->toDateString(),
                'starts_at' => $start,
                'ends_at' => $start->copy()->addHour(),
                'venue' => null,
                'final_price_fils' => 20_000,
            ];
        });
    }

    /** A product sale (BKG-06): dated today, no time range or venue. */
    public function sale(): static
    {
        return $this->state([
            'type' => BookingType::Sale,
            'starts_at' => now(),
            'ends_at' => null,
            'venue' => null,
            'final_price_fils' => 35_000,
        ]);
    }
}
