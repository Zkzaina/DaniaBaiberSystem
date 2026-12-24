<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * One change of a stock quantity (ERD inventory_movements; A-69): reason opening, manual, sale, cancel or receipt.
 * Items (US-026) and products (US-027) write here; the row's own quantity is the running total.
 */
class InventoryMovement extends Model
{
    public const OPENING = 'opening';

    public const MANUAL = 'manual';

    /** A ready product taken out by a confirmed event booking (US-036b, A-51) or a sale (US-047). */
    public const SALE = 'sale';

    /** A shipment received (WH-05 · US-059, through Product::receive). */
    public const RECEIPT = 'receipt';

    protected $fillable = ['movable_type', 'movable_id', 'qty_change', 'reason', 'reference', 'user_id'];

    protected function casts(): array
    {
        return ['qty_change' => 'integer'];
    }

    public function movable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
