<?php

namespace App\Support;

use App\Enums\ProductKind;
use App\Models\InventoryItem;
use App\Models\Kosha;
use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * What is stored in «المستودع» (WH-06 · US-058; BR-060): the active, non-deleted items, products and koshas whose
 * location is the warehouse, as one UNION ALL query that selects only the photo, the name, the type and the
 * quantity. No price or cost ever leaves this query, whatever the role reading it (BR-004).
 * A made-to-order product has no quantity (null, shown «—»); a kosha is one piece (A-68).
 */
final class WarehouseStock
{
    /** @var array<string, array{0: string, 1: class-string<Model>}> type => [label, model], in the prototype's order */
    public const TYPES = [
        'item' => ['غرض', InventoryItem::class],
        'product' => ['منتج', Product::class],
        'kosha' => ['كوشة', Kosha::class],
    ];

    /** @return array<string, string> type => label, for the «النوع» filter */
    public static function types(): array
    {
        return array_map(fn (array $t) => $t[0], self::TYPES);
    }

    /** Columns: row_key (type:id), type, record_id, name, name_en, quantity, thumb_id (the first photo). */
    public static function query(): QueryBuilder
    {
        $warehouse = DB::table('stock_locations')->select('id')->whereNull('branch_id');
        $parts = [];
        foreach (self::TYPES as $type => [, $class]) {
            $model = new $class;
            $table = $model->getTable();
            $thumb = DB::table('media')->select('id')
                ->where('owner_type', $model->getMorphClass())->whereColumn('owner_id', "$table.id")
                ->where('collection', $class::PHOTOS)->orderBy('sort')->orderBy('id')->limit(1);
            [$quantity, $bindings] = match ($type) {
                'product' => ["case when $table.kind = ? then null else $table.quantity end", [ProductKind::MadeToOrder->value]],
                'kosha' => ['1', []],
                default => ["$table.quantity", []],
            };

            $parts[] = DB::table($table)
                ->selectRaw("concat(?, ':', $table.id) as row_key, ? as type, $table.id as record_id, $table.name as name, $table.name_en as name_en", [$type, $type])
                ->selectRaw("$quantity as quantity", $bindings)
                ->selectSub($thumb, 'thumb_id')
                ->where("$table.is_active", true)
                ->whereNull("$table.deleted_at")
                ->whereIn("$table.location_id", $warehouse);
        }

        $union = array_shift($parts);
        foreach ($parts as $p) {
            $union->unionAll($p);
        }

        return $union;
    }
}
