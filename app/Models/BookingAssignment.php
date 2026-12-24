<?php

namespace App\Models;

use App\Casts\Fils;
use App\Enums\ConfirmationStatus;
use App\Enums\PersonType;
use App\Models\Concerns\Versioned;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A team member on a booking (FSD §10 booking_assignments; BKG-09): a freelancer or an internal user,
 * with role, amount, costume colour and confirmation. freelancer_id, role_id and costume_color_id get their
 * relations with US-021 and US-009.
 */
class BookingAssignment extends Model
{
    use HasFactory, SoftDeletes, Versioned;

    protected $fillable = [
        'booking_id', 'person_type', 'freelancer_id', 'user_id', 'role_id', 'amount_fils', 'costume_color_id',
        'group_no', 'confirmation_status', 'confirmed_by', 'confirmed_at', 'payable_id', 'note',
    ];

    protected function casts(): array
    {
        return [
            'person_type' => PersonType::class,
            'confirmation_status' => ConfirmationStatus::class,
            'amount_fils' => Fils::class,
            'group_no' => 'integer',
            'confirmed_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** The freelancer (person_type freelancer · US-021). */
    public function freelancer(): BelongsTo
    {
        return $this->belongsTo(Freelancer::class)->withTrashed();
    }

    /** The internal user (person_type user). */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(FreelancerRole::class);
    }

    public function costumeColor(): BelongsTo
    {
        return $this->belongsTo(CostumeColor::class);
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function payable(): BelongsTo
    {
        return $this->belongsTo(Payable::class);
    }
}
