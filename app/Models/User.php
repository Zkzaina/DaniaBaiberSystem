<?php

namespace App\Models;

use App\Enums\Role;
use App\Models\Concerns\Audited;
use App\Models\Concerns\MarksDemo;
use App\Models\Concerns\Versioned;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * An internal user (FSD §10 users). Signs in with the phone number (stored 962791234567) and a password.
 * The password column keeps Laravel's name «password»; the FSD calls it password_hash. It is always hashed.
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Audited, HasFactory, MarksDemo, Notifiable, Versioned;

    protected $fillable = [
        'name', 'phone', 'password', 'role', 'branch_id', 'base_salary_fils',
        'is_active', 'must_change_password',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'base_salary_fils' => 'integer',
            'failed_attempts' => 'integer',
            'locked_until' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    /** Followed by the audit log, with the labels of the prototype's staff form (SET-02). */
    protected function auditFields(): array
    {
        return [
            'name' => 'الاسم',
            'phone' => 'رقم الهاتف',
            'role' => 'الدور',
            'branch_id' => 'الفرع التعريفي',
            'base_salary_fils' => 'الراتب الأساسي',
        ];
    }

    /** «سارة · الموظفة», as the prototype's «إنشاء» line. */
    public function auditTitle(): string
    {
        return $this->name.' · '.$this->role->label();
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** Bookings she created: «مثبّتة الحجز», the commission owner (BR-150; FOUNDATION). */
    public function createdBookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'created_by');
    }

    /** Bookings she follows up («الموظفة المسؤولة»). */
    public function followedBookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'responsible_user_id');
    }

    /** Her places in booking teams as internal team (BKG-09). */
    public function assignments(): HasMany
    {
        return $this->hasMany(BookingAssignment::class);
    }

    /** Amounts owed to her for internal team work (A-39). */
    public function payables(): HasMany
    {
        return $this->hasMany(Payable::class);
    }

    public function hasRole(Role ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /** The media collection of the profile photo (AUTH-04 field 1, US-003): one photo at most. */
    public const AVATAR = 'avatar';

    /** The profile photo, or null: then the first letter of the name shows (AUTH-04 field 1). */
    public function avatarUrl(): ?string
    {
        return Media::of($this, self::AVATAR)->first()?->url();
    }

    public function initial(): string
    {
        return mb_substr(trim($this->name), 0, 1);
    }

    /** Route name of the page this user lands on after sign-in (FSD §4.2). */
    public function homeRoute(): string
    {
        return $this->role->homeRoute();
    }
}
