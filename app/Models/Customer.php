<?php

namespace App\Models;

use App\Enums\CustomerSource;
use App\Models\Concerns\Audited;
use App\Models\Concerns\MarksDemo;
use App\Models\Concerns\Versioned;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A customer (FSD §10 customers). The phone is stored as 962… and is unique among customers not in the
 * trash (BR-101): the database column live_phone enforces it. Created and edited in CUS-02 (US-019), which
 * writes an audit line for the new customer and for each changed field (FSD §7.5).
 */
class Customer extends Model
{
    use Audited { auditValue as auditValueOf; }
    use HasFactory, SoftDeletes, Versioned;
    use MarksDemo;

    /** A customer known by number only (A-60), as the prototype names her. */
    public const NO_NAME = 'بدون اسم';

    protected $fillable = ['name', 'phone', 'whatsapp', 'area', 'source', 'notes'];

    /** name_search: the folded name the general search compares (US-007). */
    protected $hidden = ['live_phone', 'name_search'];

    protected function casts(): array
    {
        return ['source' => CustomerSource::class];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** The name, or «بدون اسم» for a customer known by number only. */
    public function displayName(): string
    {
        return filled($this->name) ? $this->name : self::NO_NAME;
    }

    public function auditTitle(): string
    {
        return filled($this->name) ? $this->name : Phone::format($this->phone);
    }

    protected function auditFields(): array
    {
        return [
            'name' => 'الاسم', 'phone' => 'رقم الهاتف', 'whatsapp' => 'رقم واتساب',
            'area' => 'المنطقة', 'source' => 'مصدر العميل', 'notes' => 'ملاحظات',
        ];
    }

    protected function auditValue(string $key, mixed $value): string
    {
        if ($key === 'whatsapp' && filled($value)) {
            return Phone::format((string) $value);
        }

        return $this->auditValueOf($key, $value);
    }
}
