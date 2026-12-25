<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** One item and quantity of a warehouse task: names and quantities only, never prices (BR-004). */
class WarehouseTaskItem extends Model
{
    protected $fillable = ['task_id', 'item_type', 'item_id', 'qty', 'checked'];

    protected function casts(): array
    {
        return ['qty' => 'integer', 'checked' => 'boolean'];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(WarehouseTask::class, 'task_id');
    }

    public function item(): MorphTo
    {
        return $this->morphTo();
    }

    /** Adds «thumb_id»: the first photo of the item, product or kosha (US-054). */
    public function scopeWithThumb(Builder $query): Builder
    {
        return $query->select('warehouse_task_items.*')->selectSub(
            Media::query()->select('media.id')
                ->whereColumn('media.owner_type', 'warehouse_task_items.item_type')
                ->whereColumn('media.owner_id', 'warehouse_task_items.item_id')
                ->where('media.collection', 'photos')->orderBy('media.sort')->orderBy('media.id')->limit(1), 'thumb_id');
    }
}
