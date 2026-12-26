<?php

namespace App\Models;

use App\Casts\Fils;
use App\Enums\PayableStatus;
use App\Enums\PayableType;
use App\Enums\PurchaseStatus;
use App\Models\Concerns\Audited;
use App\Models\Concerns\AuditsExtraRows;
use App\Models\Concerns\Versioned;
use App\Support\AmmanTime;
use App\Support\Audit;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * أمر شراء (SUP-04, SUP-05 · US-033): products bought from a supplier (BR-161). The same record is the shipment
 * the warehouse receives (WH-04, WH-05 · US-059; A-80), and it has one supplier payable of type purchase, due on
 * the expected date (A-78). The average cost changes on receipt (Product::receive), never on save.
 */
class Purchase extends Model
{
    /** The photos of the shipment, taken by the keeper at receipt (WH-05 · US-059). */
    public const PHOTOS = 'photos';

    use Audited, AuditsExtraRows {
        Audited::auditValue as auditValueOf;
        Audited::auditChangedRows as auditFieldRows;
        AuditsExtraRows::auditChangedRows insteadof Audited;
    }
    use HasFactory, Versioned;

    protected $fillable = [
        'number', 'supplier_id', 'order_date', 'expected_date', 'notes', 'status', 'total_fils', 'created_by',
        'received_at', 'received_by', 'wh_note', 'cancelled_at', 'cancelled_by',
    ];

    protected $attributes = ['status' => 'awaiting'];

    protected function casts(): array
    {
        return [
            'status' => PurchaseStatus::class,
            'order_date' => 'immutable_date',
            'expected_date' => 'immutable_date',
            'total_fils' => Fils::class,
            'received_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    public function photos(): MorphMany
    {
        return $this->morphMany(Media::class, 'owner')->where('collection', self::PHOTOS)->orderBy('sort')->orderBy('id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PurchaseLine::class)->orderBy('sort')->orderBy('id');
    }

    /** The supplier's payable for this order (FIN-02). */
    public function payable(): HasOne
    {
        return $this->hasOne(Payable::class)->where('type', PayableType::Purchase->value);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function isAwaiting(): bool
    {
        return $this->status === PurchaseStatus::Awaiting;
    }

    /** What the supplier has been paid for this order (FIN-02 payments, US-066). */
    public function paidFils(): int
    {
        return (int) ($this->payable?->paid_fils ?? 0);
    }

    /** «متأخرة»: still awaited after its expected date. */
    public function isLate(): bool
    {
        return $this->isAwaiting() && $this->expected_date->lt(CarbonImmutable::today(AmmanTime::ZONE));
    }

    /**
     * SUP-04 «حالة الدفع», as the prototype: [key, label, badge]. Keys due, part, paid, cancelled.
     *
     * @return array{0: string, 1: string, 2: string}
     */
    public function payState(): array
    {
        $p = $this->payable;

        return match (true) {
            ! $p => ['none', '—', 'st-draft'],
            $p->status === PayableStatus::Cancelled => ['cancelled', 'ملغى', 'st-void'],
            $p->status === PayableStatus::Paid => ['paid', 'مدفوع', 'st-ok'],
            (int) $p->paid_fils > 0 => ['part', 'مدفوع جزئياً', 'st-pending'],
            default => ['due', 'غير مدفوع', 'st-pending'],
        };
    }

    /** The lines as the audit shows them: «المنتج × الكمية @ السعر»، … */
    public static function linesText(iterable $lines): string
    {
        $parts = [];
        foreach ($lines as $l) {
            $name = $l['name'] ?? Product::withTrashed()->find($l['product_id'])?->name ?? '—';
            $parts[] = $name.' × '.$l['qty'].' @ '.money((int) $l['unit_cost_fils']);
        }

        return $parts ? implode('، ', $parts) : Audit::NONE;
    }

    public function auditTitle(): string
    {
        return (string) $this->number;
    }

    /** «إنشاء»: the number and the total, as the prototype. */
    public function auditCreateRows(): array
    {
        $rows = [Audit::row(Audit::NONE, null, $this->number.' · '.money((int) $this->total_fils)), ...$this->extraAuditRows];
        $this->extraAuditRows = [];

        return $rows;
    }

    protected function auditFields(): array
    {
        return [
            'supplier_id' => 'المورد', 'order_date' => 'تاريخ الأمر', 'expected_date' => 'التاريخ المتوقع',
            'notes' => 'ملاحظات', 'total_fils' => 'الإجمالي', 'status' => 'الحالة',
        ];
    }

    protected function auditValue(string $key, mixed $value): string
    {
        return match ($key) {
            'order_date', 'expected_date' => $value ? AmmanTime::date(CarbonImmutable::parse($value)) : Audit::NONE,
            'status' => $value ? ($value instanceof PurchaseStatus ? $value : PurchaseStatus::from($value))->label() : Audit::NONE,
            default => $this->auditValueOf($key, $value),
        };
    }
}
