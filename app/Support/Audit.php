<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Writes audit lines (FSD §7.5). The acting user, IP and device are taken from the current request.
 *
 *     Audit::log('login', $user);
 *     Audit::log('login_failed', $user, ['phone' => '962791234567'], actor: null);
 */
final class Audit
{
    /** Sign-in actions written by US-001. */
    public const LOGIN = 'login';

    public const LOGIN_FAILED = 'login_failed';

    public const LOCKED_OUT = 'locked_out';

    /** «تصدير» of a list (CMP-11): the list's name, the search and the filters. */
    public const EXPORT = 'export';

    /**
     * @param  User|null|false  $actor  the user who did it; null = nobody signed in (guest); false = the signed-in user
     */
    public static function log(string $action, ?Model $entity = null, ?array $changes = null, User|null|false $actor = false): AuditLog
    {
        $actor = $actor === false ? auth()->user() : $actor;
        $request = request();

        return AuditLog::create([
            'actor_type' => $actor ? 'user' : 'guest',
            'user_id' => $actor?->getKey(),
            'action' => $action,
            'entity_type' => $entity?->getMorphClass(),
            'entity_id' => $entity?->getKey(),
            'changes' => $changes,
            'ip' => $request?->ip(),
            'device' => $request ? Str::limit((string) $request->userAgent(), 250, '') : null,
        ]);
    }
}
