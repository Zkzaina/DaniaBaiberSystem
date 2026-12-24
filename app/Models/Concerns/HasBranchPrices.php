<?php

namespace App\Models\Concerns;

use App\Models\Branch;
use App\Models\PriceEntry;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * A price for each branch (BR-011), in price_entries. Shared by services (US-023), koshas (US-024), packages
 * (US-025), items (US-026) and products (US-027). A booking line copies the price when it is added (BR-034), so
 * changing a price here never changes an existing booking.
 */
trait HasBranchPrices
{
    public function prices(): MorphMany
    {
        return $this->morphMany(PriceEntry::class, 'priceable');
    }

    /** branch id => price in fils. */
    public function priceMap(): array
    {
        return $this->prices->mapWithKeys(fn (PriceEntry $p) => [$p->branch_id => (int) $p->price_fils])->all();
    }

    public function priceFor(int $branchId): ?int
    {
        return $this->priceMap()[$branchId] ?? null;
    }

    /** The lowest price of the active branches (A-73: the default «السعر المعروض»). */
    public function lowestPrice(): ?int
    {
        $active = Branch::where('is_active', true)->pluck('id')->all();
        $prices = array_intersect_key($this->priceMap(), array_flip($active));

        return $prices ? min($prices) : null;
    }

    /**
     * Saves the prices given (branch id => fils); branches not given keep theirs (a disabled branch's price stays).
     * Returns one audit row per changed price: «السعر في {الفرع}», old and new.
     */
    public function savePrices(array $prices): array
    {
        $before = $this->priceMap();
        $names = Branch::whereKey(array_keys($prices))->pluck('name', 'id');
        $rows = [];
        foreach ($prices as $branchId => $fils) {
            $old = $before[$branchId] ?? null;
            if ($old === $fils) {
                continue;
            }
            $this->prices()->updateOrCreate(['branch_id' => $branchId], ['price_fils' => $fils]);
            $rows[] = Audit::row('السعر في '.$names[$branchId], $old === null ? null : money($old), money($fils));
        }
        $this->unsetRelation('prices');

        return $rows;
    }

    /** The rows with no price for the branch (W-802). */
    public function scopeMissingPriceFor(Builder $q, int $branchId): void
    {
        $q->whereDoesntHave('prices', fn (Builder $p) => $p->where('branch_id', $branchId));
    }
}
