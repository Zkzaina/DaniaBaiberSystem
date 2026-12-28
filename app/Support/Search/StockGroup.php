<?php

namespace App\Support\Search;

use App\Models\InventoryItem;
use App\Models\Product;

/** «الأغراض والمنتجات» (FSD GEN-01, prototype): stock items first, then products, by name. A row shows the name and opens its form. */
final class StockGroup extends NamedGroup
{
    protected const KINDS = [InventoryItem::class => 'inv02', Product::class => 'inv04'];

    public function key(): string
    {
        return 'stock';
    }

    public function title(): string
    {
        return 'الأغراض والمنتجات';
    }

    public function listScreen(): string
    {
        return 'INV-01';
    }
}
