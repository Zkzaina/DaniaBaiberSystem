<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One in-app notification (FSD §10 notifications, NTF-01, US-006). Notices are sent through App\Support\Notices. */
class Notification extends Model
{
    public const UPDATED_AT = null;

    /** Notices older than this are not shown or counted (A-98). */
    public const KEEP_DAYS = 90;

    /** The bell list shows the last 10; the page adds 25 at a time (CMP-03). */
    public const BELL = 10;

    public const PAGE = 25;

    /**
     * The only notices a warehouse keeper may receive (FSD §8): tasks, shipments and returns,
     * with no customer name, amount or price (BR-004, NFR-08).
     */
    public const FOR_WAREHOUSE = ['N-17', 'N-18', 'N-25', 'N-26'];

    /** The icon of each code, as in the prototype; others show the bell. */
    private const ICONS = [
        'N-13' => 'sun', 'N-14' => 'ware', 'N-15' => 'ware', 'N-16' => 'ship', 'N-17' => 'check', 'N-18' => 'alert',
        'N-19' => 'drum', 'N-20' => 'people', 'N-21' => 'truck', 'N-22' => 'msg', 'N-23' => 'people', 'N-24' => 'star',
        'N-25' => 'ship', 'N-26' => 'clock', 'N-27' => 'user', 'N-32' => 'alert',
    ];

    protected $fillable = ['user_id', 'code', 'text', 'link', 'read_at', 'alert_key'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime', 'created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The notices a user sees: theirs, from the last 90 days; a warehouse keeper only the warehouse codes. */
    public function scopeVisibleTo(Builder $q, User $user): void
    {
        $q->where('user_id', $user->id)->where('created_at', '>=', now()->subDays(self::KEEP_DAYS));

        if ($user->role === Role::WH) {
            $q->whereIn('code', self::FOR_WAREHOUSE);
        }
    }

    /** The number on the bell (CMP-01): «99+» above 99, nothing at 0. */
    public static function badge(User $user): ?string
    {
        $n = static::query()->visibleTo($user)->whereNull('read_at')->count();

        return $n === 0 ? null : ($n > 99 ? '99+' : (string) $n);
    }

    public function icon(): string
    {
        return self::ICONS[$this->code] ?? 'bell';
    }

    /** Where the notice leads (FSD §8 «يفتح»): a path inside the system, otherwise the user's home page. */
    public function target(User $user): string
    {
        $link = (string) $this->link;

        // a link made with route() starts with the site's own address (APP_URL when the scheduler wrote it): keep its path
        foreach ([url('/'), (string) config('app.url')] as $site) {
            $site = rtrim($site, '/');
            if ($site !== '' && str_starts_with($link, $site.'/')) {
                $link = substr($link, strlen($site));

                break;
            }
        }

        return str_starts_with($link, '/') && ! str_starts_with($link, '//') ? url($link) : route($user->homeRoute());
    }
}
