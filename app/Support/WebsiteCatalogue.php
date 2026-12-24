<?php

namespace App\Support;

use App\Models\Kosha;
use App\Models\Package;
use App\Models\Product;
use App\Models\Service;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * The catalogue items shown on the public website (BR-170): what SET-12 «عناصر مميزة» picks from and what the
 * home page shows. One place, so an item hidden from the website in its catalogue screen leaves the featured
 * items at once, with no change in SET-12 (US-018 AC-1).
 *
 * $sources is empty until the catalogue is built: US-023 (services), US-024 (koshas), US-025 (packages) and
 * US-027 (products) add theirs as kind => [label, model]. The model gives a `name` (and `name_en`) and a
 * scopeOnWebsite() that keeps only active items shown on the website (and not deleted).
 */
final class WebsiteCatalogue
{
    /** @var array<string, array{0: string, 1: class-string<Model>}> */
    public static array $sources = [
        'service' => ['خدمة', Service::class],   // US-023
        'product' => ['منتج', Product::class],   // US-027
        'kosha' => ['كوشة', Kosha::class],   // US-024
        'package' => ['باقة', Package::class],   // US-025
    ];

    /** Every item visible on the website: key «service:5» => [kind label, name, name_en]. */
    public static function visible(): Collection
    {
        $items = collect();
        foreach (self::$sources as $kind => [$label, $class]) {
            foreach ($class::query()->onWebsite()->orderBy('name')->get() as $m) {
                $items->put($kind.':'.$m->getKey(), ['kind' => $label, 'name' => $m->name, 'name_en' => $m->name_en ?? null]);
            }
        }

        return $items;
    }

    /** The chosen keys that are still visible, in their order: hidden or deleted items drop out. */
    public static function only(array $keys): Collection
    {
        $visible = self::visible();

        return collect($keys)->filter(fn ($k) => $visible->has($k))->mapWithKeys(fn ($k) => [$k => $visible[$k]]);
    }
}
