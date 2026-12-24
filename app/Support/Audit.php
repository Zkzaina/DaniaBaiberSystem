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
 *     Audit::log('تأجيل', $booking, [Audit::row('الموعد', '12/05/2027', 'بلا موعد')]);
 *
 * Lines shown in the «السجل» tab (CMP-15) keep their changes as rows made with Audit::row(): the field and
 * its old and new values, already written as the screen shows them, so a line still reads the same later.
 * Models with the Audited trait write their create, edit, delete and restore lines by themselves.
 * Never put passwords, keys or verification codes in a line.
 */
final class Audit
{
    /** Sign-in actions written by US-001. */
    public const LOGIN = 'login';

    public const LOGIN_FAILED = 'login_failed';

    public const LOCKED_OUT = 'locked_out';

    /** «تصدير» of a list (CMP-11): the list's name, the search and the filters. */
    public const EXPORT = 'export';

    /** Written by the Audited trait. */
    public const CREATE = 'create';

    public const UPDATE = 'update';

    public const DELETE = 'delete';

    public const RESTORE = 'restore';

    /** «إنشاء دفعة» on the booking (BKG-10, US-035). */
    public const PAYMENT = 'payment';

    /** Shown when a value is empty, as in the prototype. */
    public const NONE = '—';

    /**
     * @param  User|null|false  $actor  the user who did it; null = nobody signed in (guest); false = the signed-in
     *                                  user, or the system when a scheduled job or command runs with nobody signed in
     */
    public static function log(string $action, ?Model $entity = null, ?array $changes = null, User|null|false $actor = false): AuditLog
    {
        $type = $actor === null ? 'guest' : 'user';
        if ($actor === false) {
            $actor = auth()->user();
            $type = $actor ? 'user' : (app()->runningInConsole() ? 'system' : 'guest');
        }
        $request = request();

        return AuditLog::create([
            'actor_type' => $type,
            'user_id' => $actor?->getKey(),
            'action' => $action,
            'entity_type' => $entity?->getMorphClass(),
            'entity_id' => $entity?->getKey(),
            'changes' => $changes,
            'ip' => $request?->ip(),
            'device' => $request ? Str::limit((string) $request->userAgent(), 250, '') : null,
        ]);
    }

    /** One row of the «السجل» tab: the field, the value before and the value after. */
    public static function row(string $field, ?string $from, ?string $to): array
    {
        $show = fn (?string $v) => $v === null || trim($v) === '' ? self::NONE : $v;

        return ['field' => $show($field), 'from' => $show($from), 'to' => $show($to)];
    }
}
