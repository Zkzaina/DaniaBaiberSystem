<?php

namespace App\Support;

use App\Enums\Role;
use App\Messaging\Messenger;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;

/**
 * Sends in-app notices (channel «تطبيق», FSD §8). The stories that raise an event call this with the
 * notice's code, its values and the path it opens. A warehouse keeper never receives a notice outside
 * Notification::FOR_WAREHOUSE, so customer names, amounts and prices never reach them (BR-004).
 */
final class Notices
{
    /**
     * @param  User|iterable<User>  $to
     * @param  array<string, string|int>  $vars
     * @param  ?string  $variant  which text of a code that has several (N-18: lang/ar/notifications.php «N-18.{variant}»)
     * @param  ?string  $alertKey  a dedupe key of a team alert (US-091): the recipient's id is added to it, and a notice
     *                             whose key was already written is not written again
     * @param  ?string  $textKey  another text of the same code (N-05-team, N-06-none), as Messenger::toRecipient takes it
     * @return int how many notices were created
     */
    public static function send(User|iterable $to, string $code, array $vars = [], ?string $link = null, ?string $variant = null, ?string $alertKey = null, ?string $textKey = null): int
    {
        $text = Str::limit(Messenger::text($textKey ?? ($variant === null ? $code : $code.'.'.$variant), $vars), 497);
        $sent = 0;

        foreach ($to instanceof User ? [$to] : $to as $user) {
            if ($user->role === Role::WH && ! in_array($code, Notification::FOR_WAREHOUSE, true)) {
                continue;
            }

            $key = $alertKey === null ? null : $alertKey.'|'.$user->id;
            if ($key !== null && Notification::query()->where('alert_key', $key)->exists()) {
                continue;
            }

            try {
                $notice = Notification::create(['user_id' => $user->id, 'code' => $code, 'text' => $text, 'link' => $link, 'alert_key' => $key]);
            } catch (UniqueConstraintViolationException) {
                continue;   // another run wrote the same alert first: the unique key keeps it to one notice
            }
            PushDevices::notify($notice);   // US-003: the browsers this user switched on
            $sent++;
        }

        return $sent;
    }
}
