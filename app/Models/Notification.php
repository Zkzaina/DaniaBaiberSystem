<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One in-app notification (FSD §10 notifications, NTF-01). The list and its actions come with US-006. */
class Notification extends Model
{
    public const UPDATED_AT = null;

    /** Notices older than this are not shown or counted (A-98). */
    public const KEEP_DAYS = 90;

    protected $fillable = ['user_id', 'code', 'text', 'link', 'read_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime', 'created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The notices a user sees: theirs, from the last 90 days. */
    public function scopeVisibleTo(Builder $q, User $user): void
    {
        $q->where('user_id', $user->id)->where('created_at', '>=', now()->subDays(self::KEEP_DAYS));
    }

    /** The number on the bell (CMP-01): «99+» above 99, nothing at 0. */
    public static function badge(User $user): ?string
    {
        $n = static::query()->visibleTo($user)->whereNull('read_at')->count();

        return $n === 0 ? null : ($n > 99 ? '99+' : (string) $n);
    }
}
