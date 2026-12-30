<?php

namespace App\Support;

use App\Models\Kosha;
use App\Models\Media;
use App\Models\Package;
use App\Models\Product;
use App\Models\Service;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as Rows;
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

    /**
     * The visible rows of a kind for the public pages (US-071), in the catalogue's order, by name (A-95): each with
     * photo_id, its first photo, and a package with items_count, its lines («تشمل {العدد} عناصر»).
     */
    public static function query(string $kind): Builder
    {
        $class = self::$sources[$kind][1];
        $model = new $class;
        $table = $model->getTable();

        return $class::query()->onWebsite()->select("$table.*")
            ->selectSub(Media::query()->select('id')->where('owner_type', $model->getMorphClass())->whereColumn('owner_id', "$table.id")
                ->where('collection', 'photos')->orderBy('sort')->orderBy('id')->limit(1), 'photo_id')
            ->when($model instanceof Package, fn (Builder $q) => $q->withCount('items'))
            ->orderBy("$table.name")->orderBy("$table.id");
    }

    /**
     * «تشمل» of packages (WEB-06, and the landing front of WEB-01): what a booking would take from each, so without its
     * disabled or deleted lines (W-651), in the package's order. The lines of all the packages are read together.
     *
     * @return array<int, list<array{0: Model, 1: int}>> package id => [row, quantity]
     */
    public static function contents(Package ...$packages): array
    {
        Rows::make($packages)->loadMissing('items');
        $lists = array_map(fn (Package $package) => $package->itemList(), $packages);
        $lines = Package::resolve(array_merge(...array_values($lists)));
        $contents = [];
        foreach (array_values($packages) as $i => $package) {
            $contents[$package->getKey()] = collect(array_splice($lines, 0, count($lists[$i])))
                ->filter(fn (array $line) => $line[3]?->is_active && ! $line[3]->trashed())
                ->map(fn (array $line) => [$line[3], $line[2]])->values()->all();
        }

        return $contents;
    }

    /** The chosen keys («service:5») that are still visible, as rows of query(), in their order. */
    public static function rows(array $keys): Collection
    {
        $rows = collect();
        foreach (collect($keys)->map(fn ($k) => explode(':', (string) $k, 2))->groupBy(0) as $kind => $pairs) {
            if (isset(self::$sources[$kind])) {
                foreach (self::query($kind)->findMany($pairs->pluck(1)) as $row) {
                    $rows->put($kind.':'.$row->getKey(), $row);
                }
            }
        }

        return collect($keys)->filter(fn ($k) => $rows->has($k))->mapWithKeys(fn ($k) => [$k => $rows[$k]]);
    }
}
