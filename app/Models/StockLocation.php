<?php

namespace App\Models;

use App\Models\Concerns\Versioned;
use Illuminate\Database\Eloquent\Builder;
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

    /** The warehouse «المستودع»: the location with no branch (US-026). */
    public static function warehouse(): self
    {
        return static::query()->whereNull('branch_id')->orderBy('id')->firstOrFail();
    }

    /**
     * «الموقع» of items, products and koshas (A-70): the active branches in «الترتيب» order, then «المستودع», plus the
     * location a record already holds even if its branch was disabled since (A-58).
     *
     * @return array<int, string> id => name
     */
    public static function choices(?int $currentId = null): array
    {
        return static::query()
            ->where(fn (Builder $q) => $q->where('is_active', true)->when($currentId, fn (Builder $q) => $q->orWhere('id', $currentId)))
            ->orderByRaw('branch_id is null')
            ->orderBy(Branch::query()->select('sort')->whereColumn('branches.id', 'stock_locations.branch_id'))->orderBy('id')
            ->pluck('name', 'id')->all();
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
