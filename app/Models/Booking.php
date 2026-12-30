<?php

namespace App\Models;

use App\Casts\Fils;
use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\TransportType;
use App\Models\Concerns\Audited;
use App\Models\Concerns\AuditsExtraRows;
use App\Models\Concerns\MarksDemo;
use App\Models\Concerns\Versioned;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A booking of any type (FSD §10 bookings). Started by US-005 with the follow-up and commission owner;
 * the shared columns and relations come from FOUNDATION. Rules, validation and status changes belong to
 * each booking story. Audited since US-030: «إنشاء» lists every value, «تعديل» one row per changed field (BKG-03).
 */
class Booking extends Model
{
    use Audited, AuditsExtraRows {
        Audited::auditValue as private auditedValue;
        Audited::auditChangedRows as auditFieldRows;
        AuditsExtraRows::auditChangedRows insteadof Audited;
    }
    use HasFactory, SoftDeletes, Versioned;
    use MarksDemo;

    /** BKG-03 field 11 «صور مرفقة» (CMP-06, up to 10). */
    public const PHOTOS = 'attachments';

    /** «مفتوحة»: the statuses whose follow-up is handed over when the follower is disabled (BR-005). */
    public const OPEN = ['draft', 'confirmed', 'postponed', 'delivered', 'returned'];

    /** venue_search: the folded venue the general search compares (US-007). */
    protected $hidden = ['venue_search'];

    protected $fillable = [
        'number', 'type', 'status', 'branch_id', 'customer_id', 'event_type_id', 'event_date',
        'starts_at', 'ends_at', 'postponed_without_date', 'venue', 'map_url', 'address',
        'delivery_method', 'delivery_address', 'delivery_at', 'return_at', 'final_price_fils', 'final_price_edited', 'notes',
        'responsible_user_id', 'created_by', 'is_imported', 'cancel_reason', 'cancelled_at', 'cancelled_by', 'completed_at',
        'review_token', 'contract_terms_snapshot', 'contract_terms_snapshot_at',
        'transport_type', 'driver_assignment_id', 'copied_from_id',
    ];

    protected function casts(): array
    {
        return [
            'type' => BookingType::class,
            'status' => BookingStatus::class,
            'is_imported' => 'boolean',
            'final_price_edited' => 'boolean',
            'event_date' => 'date',
            'starts_at' => 'datetime',
            'delivered_at' => 'datetime',
            'collected_at' => 'datetime',
            'ends_at' => 'datetime',
            'postponed_without_date' => 'boolean',
            'postponed_from' => 'datetime',
            'postponed_at' => 'datetime',
            'delivery_at' => 'datetime',
            'return_at' => 'datetime',
            'final_price_fils' => Fils::class,
            'paid_fils' => Fils::class,
            'remaining_fils' => Fils::class,
            'list_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'completed_at' => 'datetime',
            'contract_terms_snapshot_at' => 'datetime',
            'transport_type' => TransportType::class,
            'driver_assignment_id' => 'integer',
        ];
    }

    protected function auditFields(): array
    {
        return [
            'status' => 'الحالة', 'branch_id' => 'الفرع', 'event_type_id' => 'نوع المناسبة', 'customer_id' => 'العميل',
            'event_date' => 'التاريخ', 'starts_at' => 'وقت البداية', 'ends_at' => 'وقت النهاية', 'venue' => 'المكان',
            'map_url' => 'رابط الخريطة', 'address' => 'العنوان التفصيلي', 'notes' => 'ملاحظات',
            'delivery_method' => 'طريقة التسليم', 'delivery_address' => 'عنوان التوصيل',
            'final_price_fils' => 'السعر النهائي',
        ];
    }

    protected function auditValue(string $key, mixed $value): string
    {
        return match ([$key, $value]) {
            ['delivery_method', 'delivery'] => 'توصيل',
            ['delivery_method', 'pickup'] => 'استلام من الفرع',
            default => $this->auditedValue($key, $value),
        };
    }

    public function auditTitle(): string
    {
        return (string) $this->number;
    }

    /** «إنشاء حجز» with every value filled (BKG-03 audit), then the rows the form added (elements, photos). */
    public function auditCreateRows(): array
    {
        $rows = [Audit::row(Audit::NONE, null, $this->auditTitle())];
        foreach ($this->auditFields() as $key => $label) {
            $value = $this->auditValue($key, $this->getAttribute($key));
            if ($value !== Audit::NONE && ! ($key === 'final_price_fils' && (int) $this->getRawOriginal($key) === 0)) {
                $rows[] = Audit::row($label, null, $value);
            }
        }
        $rows = [...$rows, ...$this->extraAuditRows];
        $this->extraAuditRows = [];

        return $rows;
    }

    public function scopeOpen(Builder $q): void
    {
        $q->whereIn('status', self::OPEN);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** BR-020. A disabled type still shows on the bookings that use it (A-58). */
    public function eventType(): BelongsTo
    {
        return $this->belongsTo(EventType::class);
    }

    public function responsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /** Who handed the rental items over (US-046). */
    public function deliverer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivered_by');
    }

    /** Who took them back. */
    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collected_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(BookingPayment::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /** «مدفوع خارجي» lines (US-034-d, BR-083), in the order they were added. */
    public function externalPayments(): HasMany
    {
        return $this->hasMany(BookingExternalPayment::class)->orderBy('sort_order')->orderBy('id');
    }

    public function payables(): HasMany
    {
        return $this->hasMany(Payable::class);
    }

    /** «عناصر الحفل» (BR-044), in the order they were added. */
    /** The arrangement details (ORG-01, US-050), one row per event booking. */
    public function organization(): HasOne
    {
        return $this->hasOne(BookingOrganization::class);
    }

    public function contractElements(): HasMany
    {
        return $this->hasMany(BookingContractElement::class)->orderBy('sort')->orderBy('id');
    }

    public function warehouseTasks(): HasMany
    {
        return $this->hasMany(WarehouseTask::class);
    }

    public function commissions(): HasMany
    {
        return $this->hasMany(Commission::class);
    }

    /** US-037-c: the team assignment that drives the team (role «سائق»), or null. */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(BookingAssignment::class, 'driver_assignment_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(BookingAssignment::class);
    }

    /** US-087a: the audit rows a save of $attributes would write, without saving (BKG-03 step 4 in edit mode). */
    public function previewChanges(array $attributes): array
    {
        $probe = clone $this;
        $probe->fill($attributes);
        $probe->syncChanges();

        return $probe->auditFieldRows();
    }
}
