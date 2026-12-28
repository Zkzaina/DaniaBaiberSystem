<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * The sign-in rules of FSD §7.1 and AUTH-01 (US-001).
 *
 * - 5 wrong attempts in a row lock sign-in for 15 minutes (E-952). Attempts are counted per phone number,
 *   registered or not, so neither E-951 nor E-952 reveals whether a number exists.
 * - A deactivated account gets E-954 only with the right password, and no session is created.
 * - Sign-in, failed attempts and lock-outs are written to the audit log.
 */
final class SignIn
{
    public const MAX_ATTEMPTS = 5;

    public const LOCK_MINUTES = 15;

    /** Set on sign-in: when the session later ends, AUTH-01 shows E-902 instead of a plain sign-in. */
    public const WAS_SIGNED_IN_COOKIE = 'dania_was_signed_in';

    private static ?string $dummyHash = null;

    /**
     * @param  string  $phone  the stored form, 962791234567 (App\Support\Phone::parse)
     * @return array{0: ?string, 1: array<string, int|string>} [error code or null, its values]
     */
    public static function attempt(string $phone, string $password, bool $remember): array
    {
        if ($minutes = self::lockedMinutes($phone)) {
            return ['E-952', ['الدقائق' => $minutes]];
        }

        $user = User::where('phone', $phone)->first();

        // the password is checked even for an unknown number, so both take the same time
        $passwordOk = Hash::check($password, $user?->password ?? (self::$dummyHash ??= Hash::make(Str::random(40))));

        if (! $user || ! $passwordOk) {
            self::failed($phone, $user);

            return ['E-951', []];
        }

        if (! $user->is_active) {
            Audit::log(Audit::LOGIN_FAILED, $user, ['phone' => $phone, 'reason' => 'inactive'], actor: null);

            return ['E-954', []];
        }

        Cache::forget(self::failsKey($phone));
        $user->forceFill(['failed_attempts' => 0, 'locked_until' => null, 'last_login_at' => now()])->save();

        Auth::login($user, $remember);
        session()->regenerate();
        PushDevices::signedIn($user);
        Cookie::queue(self::WAS_SIGNED_IN_COOKIE, '1', 60 * 24 * 400);
        Audit::log(Audit::LOGIN, $user, ['remember' => $remember], actor: $user);

        return [null, []];
    }

    /** Minutes left of a lock-out, or 0. */
    public static function lockedMinutes(string $phone): int
    {
        $until = (int) Cache::get(self::lockKey($phone), 0);
        $left = $until - now()->getTimestamp();

        return $left > 0 ? (int) ceil($left / 60) : 0;
    }

    private static function failed(string $phone, ?User $user): void
    {
        $fails = (int) Cache::get(self::failsKey($phone), 0) + 1;
        Audit::log(Audit::LOGIN_FAILED, $user, ['phone' => $phone, 'attempt' => $fails], actor: null);

        if ($fails < self::MAX_ATTEMPTS) {
            Cache::put(self::failsKey($phone), $fails, now()->addDay());
            $user?->forceFill(['failed_attempts' => $fails])->save();

            return;
        }

        $until = now()->addMinutes(self::LOCK_MINUTES);
        Cache::put(self::lockKey($phone), $until->getTimestamp(), $until);
        Cache::forget(self::failsKey($phone));
        $user?->forceFill(['failed_attempts' => 0, 'locked_until' => $until])->save();
        Audit::log(Audit::LOCKED_OUT, $user, ['phone' => $phone, 'until' => $until->toIso8601String()], actor: null);
    }

    private static function failsKey(string $phone): string
    {
        return 'sign-in:fails:'.$phone;
    }

    private static function lockKey(string $phone): string
    {
        return 'sign-in:lock:'.$phone;
    }
}
