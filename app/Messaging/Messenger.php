<?php

namespace App\Messaging;

use App\Contracts\WhatsApp;
use App\Models\Message;
use App\Models\User;

/**
 * Sends an FSD §8 WhatsApp notification and keeps it in the message log (FSD §10 messages).
 * Values named in $secret (a temporary password) reach the recipient but are stored as «••••••••» (UC-12).
 */
class Messenger
{
    public const MASK = '••••••••';

    public function __construct(private WhatsApp $whatsapp) {}

    /** The text of a notification with its values filled in. */
    public static function text(string $code, array $vars): string
    {
        $text = trans('notifications.'.$code, [], 'ar');

        foreach ($vars as $name => $value) {
            $text = str_replace('{'.$name.'}', (string) $value, $text);
        }

        // optional parts written as «{ منها رقم_الحجز}»: shown with the value when given, dropped otherwise (FSD §8)
        return preg_replace_callback('/\{([^{}]*?\s)([\p{L}_]+)\}/u', fn ($m) => array_key_exists($m[2], $vars) ? $m[1].$vars[$m[2]] : '', $text);
    }

    /**
     * @param  list<string>  $secret  names of $vars that must never be stored
     *
     * @throws NoWhatsAppNumber when the user has no number (E-722)
     */
    public function toUser(User $user, string $code, array $vars, array $secret = []): Message
    {
        if (! $user->phone) {
            throw new NoWhatsAppNumber;
        }

        $masked = $vars;
        foreach ($secret as $name) {
            $masked[$name] = self::MASK;
        }

        $sent = $this->whatsapp->send($user->phone, self::text($code, $vars), $maskedText = self::text($code, $masked));

        return Message::create([
            'template_code' => $code,
            'recipient_type' => 'user',
            'recipient_id' => $user->id,
            'phone' => $user->phone,
            'body' => $maskedText,
            'status' => Message::LOGGED,
            'attempts' => 1,
            'provider_message_id' => $sent,
        ]);
    }
}
