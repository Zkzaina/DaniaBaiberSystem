<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** One branch price of a catalogue or stock row (ERD price_entries; FSD §10 branch_prices; BR-011). */
class PriceEntry extends Model
{
    protected $fillable = ['priceable_type', 'priceable_id', 'branch_id', 'price_fils'];

    protected function casts(): array
    {
        return ['price_fils' => 'integer'];
    }

    public function priceable(): MorphTo
    {
        return $this->morphTo();
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
