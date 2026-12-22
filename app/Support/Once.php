<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * FSD §7.4: the server refuses the same request that creates a movement (a payment, a confirmation)
 * when it comes again within 10 seconds. The same request = the same user, action and data.
 */
final class Once
{
    public const SECONDS = 10;

    /** True the first time; false for the same request again within 10 seconds. */
    public static function claim(string $action, array $data = []): bool
    {
        ksort($data);
        $key = 'once:'.sha1(implode('|', [auth()->id() ?? 'guest', $action, json_encode($data)]));

        return Cache::add($key, true, self::SECONDS);
    }
}
