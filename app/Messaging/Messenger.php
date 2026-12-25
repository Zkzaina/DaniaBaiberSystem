<?php

namespace App\Messaging;

use App\Contracts\WhatsApp;
use App\Models\Message;
use App\Models\User;
use App\Support\MessageTemplates;

/**
 * Sends an FSD §8 WhatsApp notification and keeps it in the message log (FSD §10 messages).
 * Values named in $secret (a temporary password) reach the recipient but are stored as «••••••••» (UC-12).
 */
class Messenger
{
    public const MASK = '••••••••';

    public function __construct(private WhatsApp $whatsapp) {}

    /** The text of a notification with its values filled in (the in-app text; WhatsApp uses the approved template). */
    public static function text(string $code, array $vars): string
    {
        $text = trans('notifications.'.$code, [], 'ar');

        // a code with one text per event (N-18) given without its event: its first text
        return self::fill(is_array($text) ? (string) reset($text) : $text, $vars);
    }

    /** Puts the values into a text. */
    public static function fill(string $text, array $vars): string
    {
        foreach ($vars as $name => $value) {
            $text = str_replace('{'.$name.'}', (string) $value, $text);
        }

        // optional parts written as «{ منها رقم_الحجز}»: shown with the value when given, dropped otherwise (FSD §8)
        return preg_replace_callback('/\{([^{}]*?\s)([\p{L}_]+)\}/u', fn ($m) => array_key_exists($m[2], $vars) ? $m[1].$vars[$m[2]] : '', $text);
    }

    /**
     * A notice to a customer, freelancer or supplier, kept in the message log with its booking.
     * With no number the message is logged «لم تُرسل — لا يوجد رقم» (Message::NO_NUMBER, A-86) and sent to no one;
     * such a line cannot be resent.
     *
     * @return Message|null null when the template is switched off or rejected: nothing sent, nothing logged (SET-05)
     */
    public function toRecipient(string $type, ?int $id, ?string $phone, string $code, array $vars, ?int $bookingId = null, ?string $textKey = null): ?Message
    {
        $template = MessageTemplates::approved($code);
        if ($template === null) {
            return null;
        }
        // $textKey (US-040, N-06): another text of the same code from lang/ar/notifications.php, when one code has several texts
        $text = self::fill($textKey !== null ? (string) trans('notifications.'.$textKey, [], 'ar') : $template, $vars);
        $phone = filled($phone) ? $phone : null;

        return Message::create([
            'template_code' => $code,
            'recipient_type' => $type,
            'recipient_id' => $id,
            'phone' => $phone,
            'body' => $text,
            'booking_id' => $bookingId,
            'status' => $phone ? Message::LOGGED : Message::NO_NUMBER,
            'attempts' => $phone ? 1 : 0,
            'provider_message_id' => $phone ? $this->whatsapp->send($phone, $text, $text) : null,
        ]);
    }

    /**
     * US-037-b (BKG-07 #31): sends a failed message again, with the same text to the same number. The success is a new
     * line in the log and the failed line stays. A refusal by the provider (WhatsAppSendFailed) is thrown and logs nothing.
     */
    public function resend(Message $m): Message
    {
        $sent = $this->whatsapp->send($m->phone, $m->body, $m->body);

        return Message::create([
            'template_code' => $m->template_code,
            'recipient_type' => $m->recipient_type,
            'recipient_id' => $m->recipient_id,
            'phone' => $m->phone,
            'body' => $m->body,
            'booking_id' => $m->booking_id,
            'status' => Message::LOGGED,
            'attempts' => 1,
            'provider_message_id' => $sent,
        ]);
    }

    /**
     * @param  list<string>  $secret  names of $vars that must never be stored
     * @return Message|null null when the template is switched off or rejected: nothing sent, nothing logged (SET-05)
     *
     * @throws NoWhatsAppNumber when the user has no number (E-722)
     */
    public function toUser(User $user, string $code, array $vars, array $secret = []): ?Message
    {
        if (! $user->phone) {
            throw new NoWhatsAppNumber;
        }

        $masked = $vars;
        foreach ($secret as $name) {
            $masked[$name] = self::MASK;
        }

        $template = MessageTemplates::approved($code);   // the approved text, even while a newer one waits (US-012)
        if ($template === null) {
            return null;
        }

        $sent = $this->whatsapp->send($user->phone, self::fill($template, $vars), $maskedText = self::fill($template, $masked));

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
