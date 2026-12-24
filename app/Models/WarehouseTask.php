<?php

namespace App\Models;

use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A warehouse prep or return task (FSD 6.7.1, BR-061). Created on confirmation (US-036b); its screens are US-054, US-055. */
class WarehouseTask extends Model
{
    protected $fillable = ['number', 'booking_id', 'type', 'due_at', 'status', 'is_modified', 'change_summary', 'confirmed_by', 'confirmed_at', 'note'];

    protected function casts(): array
    {
        return [
            'type' => WarehouseTaskType::class,
            'status' => WarehouseTaskStatus::class,
            'due_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'is_modified' => 'boolean',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(WarehouseTaskItem::class, 'task_id');
    }

    /** The warehouse user who confirmed the task (US-048b reads it; US-054/055 write it). */
    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }
}
