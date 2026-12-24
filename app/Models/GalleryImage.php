<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A photo of the website gallery (US-018, ERD gallery_images): category and caption of one media row. */
class GalleryImage extends Model
{
    protected $fillable = ['media_id', 'category', 'caption_ar', 'caption_en', 'sort'];

    protected function casts(): array
    {
        return ['sort' => 'integer'];
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }
}
