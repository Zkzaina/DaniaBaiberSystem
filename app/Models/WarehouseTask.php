<?php

namespace App\Models;

use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Models\Concerns\Versioned;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** A warehouse prep or return task (FSD 6.7.1, BR-061). Created on confirmation (US-036b); its screens are US-054, US-055. */
class WarehouseTask extends Model
{
    use Versioned;

    /** The media collection of its photos: the preparation, or the return (BR-062, BR-063). */
    public const PHOTOS = 'photos';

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

    /** Its photos in the order they were taken (US-054 shows them; US-056 and US-057 upload them). */
    public function photos(): MorphMany
    {
        return $this->morphMany(Media::class, 'owner')->where('collection', self::PHOTOS)->orderBy('sort')->orderBy('id');
    }

    /** The warehouse user who confirmed the task (US-048b reads it; US-054/055 write it). */
    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }
}
