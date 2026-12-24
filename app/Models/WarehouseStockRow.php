<?php

namespace App\Models;

use App\Support\WarehouseStock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A row of WH-06 (US-058): read-only, over WarehouseStock::query() (the items, products and koshas in «المستودع»).
 * It carries only what the screen shows: photo, name, type and quantity; never a price or a cost (BR-004).
 */
class WarehouseStockRow extends Model
{
    protected $table = 'warehouse_stock';

    protected $primaryKey = 'row_key';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['record_id' => 'integer', 'quantity' => 'integer', 'thumb_id' => 'integer'];
    }

    public function newQuery(): Builder
    {
        return parent::newQuery()->fromSub(WarehouseStock::query(), $this->table);
    }

    /** «غرض», «منتج» or «كوشة». */
    public function typeLabel(): string
    {
        return WarehouseStock::TYPES[$this->type][0] ?? '—';
    }

    /** The first photo, opened through route('media.show') by the signed-in user; null without a photo. */
    public function thumbUrl(): ?string
    {
        return $this->thumb_id ? route('media.show', $this->thumb_id) : null;
    }
}
