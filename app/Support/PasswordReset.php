<?php

namespace App\Support;

use App\Messaging\Messenger;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * «نسيت كلمة المرور» rules (FSD §7.1, AUTH-02, US-002):
 * - a 6-digit code by WhatsApp (N-31), valid 10 minutes; only an active account gets one;
 * - at most 3 sends an hour per phone number (E-956), counted for every number, registered or not,
 *   so the screen behaves the same either way;
 * - 5 wrong tries cancel the code (E-955); a new send cancels the old code;
 * - a valid code signs the user in to AUTH-03, which they cannot leave until a new password is saved.
 */
final class PasswordReset
{
    public const VALID_MINUTES = 10;

    public const MAX_SENDS = 3;

    public const MAX_TRIES = 5;

    public const RESEND_SECONDS = 60;

    /** Set in the session after a valid code: AUTH-03 is forced (App\Http\Middleware\RequireNewPassword). */
    public const SESSION_KEY = 'password.reset';

    /** @return string|null the error code (E-956), or null when the request was taken */
    public static function send(string $phone): ?string
    {
        $key = 'otp:send:'.$phone;
        if (RateLimiter::tooManyAttempts($key, self::MAX_SENDS)) {
            return 'E-956';
        }
        RateLimiter::hit($key, 3600);

        $user = User::where('phone', $phone)->where('is_active', true)->first();
        if (! $user) {
            return null; // nothing is sent, and nothing tells the user so
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $otp = OtpCode::firstOrNew(['user_id' => $user->id]);
        $otp->fill([
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::VALID_MINUTES),
            'attempts' => 0,
            'sent_count' => $otp->sent_count + 1,
        ])->save();

        app(Messenger::class)->toUser($user, 'N-31', ['الرمز' => $code], secret: ['الرمز']);
        Audit::log('otp_request', $user, null, actor: null);

        return null;
    }

    /** @return array{0: ?string, 1: ?User} [error code (E-955, E-957) or null, the user on success] */
    public static function verify(string $phone, string $code): array
    {
        $user = User::where('phone', $phone)->where('is_active', true)->first();
        $otp = $user ? OtpCode::where('user_id', $user->id)->first() : null;

        if (! $otp) {
            return ['E-955', null];
        }

        if ($otp->expires_at->isPast()) {
            return ['E-957', null];
        }

        if (! Hash::check($code, $otp->code_hash)) {
            $otp->attempts++;
            $otp->attempts >= self::MAX_TRIES ? $otp->delete() : $otp->save();
            Audit::log('otp_failed', $user, ['attempt' => $otp->attempts], actor: null);

            return ['E-955', null];
        }

        $otp->delete();
        Audit::log('otp_ok', $user, null, actor: $user);

        return [null, $user];
    }

    /** After a valid code: signed in on this device only, held on AUTH-03. */
    public static function signIn(User $user): void
    {
        Auth::login($user);
        session()->regenerate();
        session()->put(self::SESSION_KEY, true);
    }
}
