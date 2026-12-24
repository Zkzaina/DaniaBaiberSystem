<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\InventoryItem;
use App\Models\Kosha;
use App\Models\Package;
use App\Models\Product;
use App\Models\Service;
use Illuminate\Support\Collection;

/**
 * W-802 (US-008 AC, gaps log): while an active catalogue or stock row has no price for an active branch, the
 * lists show «أكمل أسعار الفرع الجديد {الفرع} في الكتالوج والمخزون.». The koshas, packages, items and products
 * stories (US-024 to US-027) add their model to MODELS; every list shows the same warning.
 */
final class BranchPrices
{
    /** @var list<class-string> models with HasBranchPrices and an is_active column */
    public const MODELS = [Service::class, InventoryItem::class, Product::class, Kosha::class, Package::class];

    /** The active branches some active row has no price for. */
    public static function missing(): Collection
    {
        return Branch::query()->where('is_active', true)->orderBy('sort')->orderBy('id')->get()
            ->filter(fn (Branch $b) => collect(self::MODELS)->contains(fn ($class) => $class::query()->where('is_active', true)->missingPriceFor($b->id)->exists()))
            ->values();
    }

    /** The W-802 text, or null when every price is filled in. */
    public static function warning(): ?string
    {
        $missing = self::missing();

        return $missing->isEmpty() ? null : msg('W-802', ['الفرع' => $missing->pluck('name')->implode('، ')]);
    }
}
