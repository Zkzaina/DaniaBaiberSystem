<?php

namespace App\Support;

use App\Contracts\WebPush;
use App\Models\Notification;
use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * US-003 · «إشعارات المتصفح» (AUTH-04 #3): optional, for each device on its own (A-97).
 *
 * A browser is known by a cookie of its own and belongs to one user at a time. It stops receiving when she switches it
 * off, signs out, or her sessions are ended, and when another user signs in on it: a shared phone never shows her notices.
 */
final class PushDevices
{
    public const COOKIE = 'dania_device';

    /** The public key a browser needs to register; null until `php artisan push:keys` made one. */
    public static function publicKey(): ?string
    {
        return config('services.push.public_key') ?: null;
    }

    /** This browser, when the user switched its notifications on. */
    public static function current(User $user): ?PushSubscription
    {
        $device = self::device();

        return $device ? PushSubscription::query()->where('device', $device)->where('user_id', $user->id)->first() : null;
    }

    /**
     * Registers this browser for the user.
     *
     * @param  array  $subscription  what the browser gave: endpoint and keys (p256dh, auth)
     * @return bool false when it is not a subscription
     */
    public static function register(User $user, array $subscription): bool
    {
        $v = Validator::make($subscription, [
            'endpoint' => ['required', 'string', 'max:2000', 'url:https'],
            'keys.p256dh' => ['required', 'string', 'max:255', 'regex:/^[\w-]+=*$/'],
            'keys.auth' => ['required', 'string', 'max:255', 'regex:/^[\w-]+=*$/'],
        ]);
        if ($v->fails()) {
            return false;
        }

        $device = self::device() ?? (string) Str::uuid();
        PushSubscription::query()->updateOrCreate(['device' => $device], [
            'user_id' => $user->id,
            'endpoint' => $subscription['endpoint'],
            'p256dh' => $subscription['keys']['p256dh'],
            'auth' => $subscription['keys']['auth'],
        ]);
        Cookie::queue(self::COOKIE, $device, 60 * 24 * 400);

        return true;
    }

    /** This browser stops receiving, whoever it belonged to (switched off, or signed out). */
    public static function forgetThis(): void
    {
        if ($device = self::device()) {
            PushSubscription::query()->where('device', $device)->delete();
        }
    }

    /** Every browser of the user stops receiving, with their sessions (§7.1); `$keepThis` spares the one in use. */
    public static function forgetAll(User $user, bool $keepThis = false): void
    {
        PushSubscription::query()->where('user_id', $user->id)
            ->when($keepThis && self::device(), fn ($q) => $q->where('device', '!=', self::device()))
            ->delete();
    }

    /** Another user signed in here: the notices of the one before stop on this browser. */
    public static function signedIn(User $user): void
    {
        if ($device = self::device()) {
            PushSubscription::query()->where('device', $device)->where('user_id', '!=', $user->id)->delete();
        }
    }

    /** A new in-app notice, to every browser its user switched on. */
    public static function notify(Notification $notice): void
    {
        foreach (PushSubscription::query()->where('user_id', $notice->user_id)->get() as $device) {
            app(WebPush::class)->send($device, $notice);
        }
    }

    private static function device(): ?string
    {
        $id = request()->cookie(self::COOKIE);

        return is_string($id) && Str::isUuid($id) ? $id : null;
    }
}
