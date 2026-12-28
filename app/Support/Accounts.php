<?php

namespace App\Support;

use App\Messaging\Messenger;
use App\Messaging\NoWhatsAppNumber;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Staff account actions shared by SET-01, SET-02 and AUTH-03 (US-004). */
final class Accounts
{
    /** No 0/O, 1/l/I: easy to read in a WhatsApp message. */
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';

    /** A temporary password: 8 letters and digits, with at least one of each (SET-02 #1). */
    public static function temporaryPassword(): string
    {
        do {
            $pw = '';
            for ($i = 0; $i < 8; $i++) {
                $pw .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
        } while (! preg_match('/\d/', $pw) || ! preg_match('/[A-Za-z]/', $pw));

        return $pw;
    }

    /** The rule of AUTH-03 field 2: 8 characters or more, with a letter and a digit (E-953). */
    public static function strongEnough(string $password): bool
    {
        return mb_strlen($password) >= 8 && preg_match('/\p{L}/u', $password) && preg_match('/\d/', $password);
    }

    /**
     * A new temporary password, to be changed at the next sign-in (AUTH-03), sent with N-30.
     *
     * @throws NoWhatsAppNumber
     */
    public static function issueTemporaryPassword(User $user): void
    {
        $password = self::temporaryPassword();

        $user->forceFill(['password' => $password, 'must_change_password' => true])->saveQuietly();

        app(Messenger::class)->toUser($user, 'N-30', [
            'الاسم' => $user->name,
            'رابط_النظام' => url('/'),
            'الرقم' => Phone::format($user->phone),
            'كلمة_المرور' => $password,
        ], secret: ['كلمة_المرور']);
    }

    /** Ends every session of the user at once, on all devices, «تذكرني» included (§7.1). */
    public static function endSessions(User $user, ?string $except = null): void
    {
        DB::table('sessions')->where('user_id', $user->id)
            ->when($except, fn ($q) => $q->where('id', '!=', $except))
            ->delete();
        PushDevices::forgetAll($user, keepThis: $except !== null);

        if (! $except) {
            $user->forceFill(['remember_token' => Str::random(60)])->saveQuietly();
        }
    }
}
