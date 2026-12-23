<?php

namespace App\Models;

use App\Models\Concerns\Versioned;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A stock location (ERD v0.1 stock_locations): a branch's own, made with the branch (US-008), or the warehouse. */
class StockLocation extends Model
{
    use Versioned;

    protected $fillable = ['name', 'branch_id', 'sort', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort' => 'integer'];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
