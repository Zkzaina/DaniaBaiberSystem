<?php

namespace App\Support;

use App\Enums\Role;
use App\Messaging\Messenger;
use App\Models\Notification;
use App\Models\User;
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
     * @return int how many notices were created
     */
    public static function send(User|iterable $to, string $code, array $vars = [], ?string $link = null, ?string $variant = null): int
    {
        $text = Str::limit(Messenger::text($variant === null ? $code : $code.'.'.$variant, $vars), 497);
        $sent = 0;

        foreach ($to instanceof User ? [$to] : $to as $user) {
            if ($user->role === Role::WH && ! in_array($code, Notification::FOR_WAREHOUSE, true)) {
                continue;
            }

            Notification::create(['user_id' => $user->id, 'code' => $code, 'text' => $text, 'link' => $link]);
            $sent++;
        }

        return $sent;
    }
}
