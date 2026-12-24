<?php

namespace App\Models;

use App\Casts\Fils;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A product line of a purchase order (SUP-05 field 4): quantity, unit cost and line total, in integer fils. */
class PurchaseLine extends Model
{
    protected $fillable = ['purchase_id', 'product_id', 'qty', 'unit_cost_fils', 'total_fils', 'sort'];

    protected function casts(): array
    {
        return ['qty' => 'integer', 'unit_cost_fils' => Fils::class, 'total_fils' => Fils::class];
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }
}
