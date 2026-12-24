<?php

namespace App\Models;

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
}
