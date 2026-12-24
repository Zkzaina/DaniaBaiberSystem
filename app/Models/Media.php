<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A photo (ERD «media»). The file is on the private «media» disk and opens only
 * through route('media.show'), which needs a signed-in user (FSD §7.2). The website photos of SET-12 (US-018)
 * are on the «website» disk and open for everyone through route('website.photo').
 */
class Media extends Model
{
    protected $table = 'media';

    protected $fillable = ['owner_type', 'owner_id', 'collection', 'path', 'sort', 'uploaded_by'];

    protected function casts(): array
    {
        return ['sort' => 'integer'];
    }

    public function owner(): MorphTo
    {
        return $this->morphTo();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /** The photos of one owner's collection, in display order. */
    public function scopeOf(Builder $query, Model $owner, string $collection): Builder
    {
        return $query->where('owner_type', $owner->getMorphClass())
            ->where('owner_id', $owner->getKey())
            ->where('collection', $collection)
            ->orderBy('sort')->orderBy('id');
    }

    /** The disk of an owner's photos: «website» for SET-12's content, «media» for everything else. */
    public static function diskFor(Model $owner): string
    {
        return $owner instanceof WebsiteContent ? 'website' : 'media';
    }

    public function isWebsite(): bool
    {
        return $this->owner_type === (new WebsiteContent)->getMorphClass();
    }

    public function disk(): string
    {
        return $this->isWebsite() ? 'website' : 'media';
    }

    public function url(): string
    {
        return $this->isWebsite() ? route('website.photo', $this) : route('media.show', $this);
    }
}
