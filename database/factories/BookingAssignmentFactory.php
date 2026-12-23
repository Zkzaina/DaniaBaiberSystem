<?php

namespace Database\Factories;

use App\Enums\ConfirmationStatus;
use App\Enums\PersonType;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\FreelancerRole;
use App\Models\Payable;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An internal user in a booking team, unconfirmed (BR-055), amount 0 (A-39). States: confirmed(), withPayable().
 * The role is a new freelancer role (US-009); the freelancer state comes with US-021.
 *
 * @extends Factory<BookingAssignment>
 */
class BookingAssignmentFactory extends Factory
{
    protected $model = BookingAssignment::class;

    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'person_type' => PersonType::User,
            'user_id' => User::factory(),
            'role_id' => FreelancerRole::factory(),
            'amount_fils' => 0,
            'confirmation_status' => ConfirmationStatus::Unconfirmed,
        ];
    }

    public function confirmed(): static
    {
        return $this->state([
            'confirmation_status' => ConfirmationStatus::Confirmed,
            'confirmed_by' => User::factory(),
            'confirmed_at' => now(),
        ]);
    }

    /** With an amount and its payable (A-39: a payable only when the amount is above 0). */
    public function withPayable(int $fils = 25_000): static
    {
        return $this->state(['amount_fils' => $fils])->afterCreating(function (BookingAssignment $assignment) use ($fils) {
            $payable = Payable::factory()->userAssignment()->create([
                'booking_id' => $assignment->booking_id,
                'user_id' => $assignment->user_id,
                'amount_fils' => $fils,
            ]);
            // the link is part of building the row, not a change: the version stays 1
            $assignment->forceFill(['payable_id' => $payable->id])->saveQuietly();
        });
    }
}
