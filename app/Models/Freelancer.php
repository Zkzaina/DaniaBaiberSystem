<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Models\Concerns\Audited;
use App\Models\Concerns\MarksDemo;
use App\Models\Concerns\Versioned;
use App\Support\AmmanTime;
use App\Support\Audit;
use App\Support\BookingAgenda;
use App\Support\Phone;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * الفري لانسرز (FSD §10 freelancers; FRL-01, FRL-02 · US-021). A person outside the staff who works in booking
 * teams, with roles from SET-04 and a usual fee per role (freelancer_role_fees). WhatsApp is stored as 962… and is
 * unique outside the trash (A-62). Deactivated people stay on their assignments but are not offered (A-58).
 */
class Freelancer extends Model
{
    use Audited { auditValue as auditValueOf;
        auditChangedRows as auditFieldRows; }
    use HasFactory, SoftDeletes, Versioned;
    use MarksDemo;

    protected $fillable = ['name', 'whatsapp', 'notes', 'is_active'];

    protected $hidden = ['live_whatsapp', 'name_search'];

    /** Extra rows for the next «تعديل» line: the roles and fees, which live in another table. */
    public array $pendingAuditRows = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** The roles with the usual fee of each (pivot usual_fee_fils, null when none), in «الترتيب» order. */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(FreelancerRole::class, 'freelancer_role_fees', 'freelancer_id', 'role_id')
            ->withPivot('usual_fee_fils')->withTimestamps()
            ->orderBy('freelancer_roles.sort')->orderBy('freelancer_roles.id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(BookingAssignment::class);
    }

    public function payables(): HasMany
    {
        return $this->hasMany(Payable::class);
    }

    /**
     * Who may be put in a booking team (BKG-09, US-037-a): active and not in the trash (A-58, FRL-01 AC-3).
     * Every assignment search uses this one query.
     */
    public static function assignable(): Builder
    {
        return static::query()->where('is_active', true)->orderBy('name')->orderBy('id');
    }

    /**
     * Whether «حذف» is refused with E-351 (A-61, gap log): any assignment in any booking, the trash included,
     * or any payable. The tables come from FOUNDATION; US-037-a and US-066 fill them.
     */
    public function hasAssignments(): bool
    {
        return BookingAssignment::withTrashed()->where('freelancer_id', $this->id)->exists()
            || Payable::withTrashed()->where('freelancer_id', $this->id)->exists();
    }

    /**
     * What a list shows of each freelancer's assignments, read with the query and not once per row (US-022):
     * month_count for FRL-01 «تعيينات هذا الشهر», upcoming_count for C-351 {العدد}.
     */
    public function scopeWithAssignmentCounts(Builder $q): Builder
    {
        return $q->withCount([
            'assignments as month_count' => fn (Builder $a) => $a->whereHas('booking', self::thisMonth(...)),
            'assignments as upcoming_count' => fn (Builder $a) => $a->whereHas('booking', self::upcoming(...)),
        ]);
    }

    /** The bookings of «تعيينات هذا الشهر», as the prototype: dated in this month and not cancelled. */
    private static function thisMonth(Builder $q): void
    {
        $first = CarbonImmutable::now(AmmanTime::ZONE)->startOfMonth();
        BookingAgenda::between($q->where('bookings.status', '!=', BookingStatus::Cancelled->value), $first, $first->endOfMonth());
    }

    /** The bookings C-351 counts as «قادمة», as the prototype: confirmed, postponed or handed over, from today on. */
    private static function upcoming(Builder $q): void
    {
        $q->whereIn('bookings.status', [BookingStatus::Confirmed->value, BookingStatus::Postponed->value, BookingStatus::Delivered->value])
            ->where('bookings.list_at', '>=', CarbonImmutable::now(AmmanTime::ZONE)->startOfDay());
    }

    /** C-351 {العدد}: upcoming assignments. */
    public function upcomingCount(): int
    {
        return (int) ($this->attributes['upcoming_count'] ?? $this->assignments()->whereHas('booking', self::upcoming(...))->count());
    }

    /**
     * The roles or fees changed (they live in freelancer_role_fees): the record is saved anyway, so its version goes up
     * (E-905) and the «تعديل» line gets this row, even when no column of its own changed.
     */
    public function rolesChanged(array $auditRow): void
    {
        $this->pendingAuditRows = [$auditRow];
        $this->original['updated_at'] = null;
        $this->updated_at = now();
    }

    /** FRL-01 «تعيينات هذا الشهر». */
    public function monthCount(): int
    {
        return (int) ($this->attributes['month_count'] ?? $this->assignments()->whereHas('booking', self::thisMonth(...))->count());
    }

    /** The roles and fees as one audit value: «طبالة 20 د.أ، دبكة». */
    public static function rolesText(array $fees): string
    {
        if (! $fees) {
            return Audit::NONE;
        }
        $names = FreelancerRole::withTrashed()->whereKey(array_keys($fees))->ordered()->pluck('name', 'id');

        return $names->map(fn ($name, $id) => $fees[$id] === null ? $name : $name.' '.money((int) $fees[$id]))->implode('، ');
    }

    /** role id => usual fee in fils (null when none), as saved. */
    public function feeMap(): array
    {
        return $this->roles->mapWithKeys(fn (FreelancerRole $r) => [$r->id => $r->pivot->usual_fee_fils === null ? null : (int) $r->pivot->usual_fee_fils])->all();
    }

    protected function auditFields(): array
    {
        return ['name' => 'الاسم', 'whatsapp' => 'رقم واتساب', 'notes' => 'ملاحظات', 'is_active' => 'الحالة'];
    }

    protected function auditChangedRows(): array
    {
        $rows = [...$this->auditFieldRows(), ...$this->pendingAuditRows];
        $this->pendingAuditRows = [];

        return $rows;
    }

    protected function auditValue(string $key, mixed $value): string
    {
        return match ($key) {
            'whatsapp' => filled($value) ? Phone::format((string) $value) : Audit::NONE,
            'is_active' => $value ? 'نشط' : 'غير نشط',
            default => $this->auditValueOf($key, $value),
        };
    }
}
