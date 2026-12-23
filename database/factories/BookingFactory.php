<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Booking> */
class BookingFactory extends Factory
{
    protected $model = Booking::class;

    private static int $seq = 0;

    public function definition(): array
    {
        $creator = fn () => User::factory()->create()->id;

        return [
            'number' => sprintf('DB-2026-%04d', ++self::$seq),
            'type' => 'event',
            'status' => 'confirmed',
            'branch_id' => fn () => Branch::query()->value('id') ?? Branch::create(['name' => 'فرع السوق', 'sort' => 1])->id,
            'starts_at' => now()->addDays(10),
            'created_by' => $creator,
            'responsible_user_id' => fn (array $a) => $a['created_by'],
        ];
    }

    public function status(string $status): static
    {
        return $this->state(['status' => $status]);
    }
}
