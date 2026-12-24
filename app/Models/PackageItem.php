<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A line of a package (CAT-06 field 11): a service, kosha, rental item or product (item_type is the LineType
 * value) with its quantity, in the order copied to the booking under the package line («ضمن الباقة», BR-013).
 */
class PackageItem extends Model
{
    protected $fillable = ['package_id', 'item_type', 'item_id', 'qty', 'sort'];

    protected function casts(): array
    {
        return ['item_id' => 'integer', 'qty' => 'integer'];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    /** The catalogue or stock row, the trash included (a deleted item is shown as inactive). */
    public function item(): ?Model
    {
        $class = Package::ITEM_TYPES[$this->item_type][1] ?? null;

        return $class ? $class::withTrashed()->find($this->item_id) : null;
    }

    /** Whether a package holds this row (E-651 for services and koshas, E-501 for items and products). */
    public static function holds(string $type, int $id): bool
    {
        return static::query()->where('item_type', $type)->where('item_id', $id)->exists();
    }
}
