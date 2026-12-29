<?php

namespace App\Messaging;

use App\Contracts\WhatsApp;
use App\Enums\Role;
use App\Jobs\SendWhatsApp;
use App\Models\Booking;
use App\Models\Message;
use App\Models\MessageTemplate;
use App\Models\User;
use App\Support\Audit;
use App\Support\MessageLog;
use App\Support\MessageTemplates;
use App\Support\Notices;
use App\Support\Refusal;
use Illuminate\Support\Str;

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
    public function toRecipient(string $type, ?int $id, ?string $phone, string $code, array $vars, ?int $bookingId = null, ?string $textKey = null, ?string $eventDay = null): ?Message
    {
        // $textKey: which text, when the code has several (N-05 and N-06: MessageTemplates::texts())
        $template = MessageTemplates::approved($code, $textKey);
        if ($template === null) {
            return null;
        }

        return $this->deliver([
            'template_code' => $code,
            'recipient_type' => $type,
            'recipient_id' => $id,
            'phone' => filled($phone) ? $phone : null,
            'booking_id' => $bookingId,
            'event_day' => $eventDay,
        ], $textKey, $template, $vars);
    }

    /** «إرسال تجربة لرقمي» (SET-05): the approved text with sample data, sent at once so its button can say whether it worked. */
    public function sample(User $user, MessageTemplate $t): Message
    {
        $template = (string) MessageTemplates::approved($t->code);

        return $this->deliver([
            'template_code' => $t->code, 'recipient_type' => 'user', 'recipient_id' => $user->id, 'phone' => $user->phone,
        ], null, $template, MessageTemplates::sampleValues($template), now: true);
    }

    /**
     * Writes the line and sends it: through the queue with the «meta» driver (App\Jobs\SendWhatsApp: three tries, then
     * «فشلت» and N-22), at once with «log», which sends nothing. With no number: a final line and no call (A-86).
     *
     * @param  list<string>  $secret
     */
    private function deliver(array $row, ?string $key, string $template, array $vars, array $secret = [], bool $now = false): Message
    {
        $masked = array_replace($vars, array_fill_keys($secret, self::MASK));
        $meta = $hidden = null;
        if (MetaTemplates::on()) {
            $meta = MetaTemplates::message($row['template_code'], $key, $template, $vars);
            $hidden = MetaTemplates::message($row['template_code'], $key, $template, $masked)['text'];
            $text = $meta['text'];
            unset($meta['text']);
        } else {
            $kept = MessageTemplates::withoutEmpty($template, $vars);
            [$text, $hidden] = [self::fill($kept, $vars), self::fill($kept, $masked)];
        }

        $row += ['body' => $hidden, 'provider_template' => $secret === [] ? $meta : null];
        if ($row['phone'] === null) {
            return Message::create($row + ['status' => Message::NO_NUMBER, 'attempts' => 0]);
        }
        if ($meta !== null && ! $now) {
            $m = Message::create($row + ['status' => Message::QUEUED, 'attempts' => 0]);
            SendWhatsApp::dispatch($m->id, $meta);

            return $m;
        }

        $id = $this->whatsapp->send($row['phone'], $text, $hidden, $meta);

        return Message::create($row + [
            'status' => $meta !== null ? Message::SENT : Message::LOGGED, 'attempts' => 1,
            'provider_message_id' => $id, 'sent_at' => $meta !== null ? now() : null,
        ]);
    }

    /**
     * A failed message is sent again with the same text to the same number, on its own row (US-060, team review
     * 22-12-2026; this replaces the new line of US-037-b): «أُرسلت» with the new attempt, or still «فشلت» with the reason
     * of the refusal. E-721 and E-722 are checked first; a refused resend throws Refusal and sends nothing. A provider
     * refusal (WhatsAppSendFailed) is kept on the row and thrown again. With the «meta» driver the row goes back to the
     * queue, «قيد الإرسال», with three new tries (S-721).
     *
     * @throws Refusal
     * @throws WhatsAppSendFailed
     */
    public function resend(Message $m): Message
    {
        if ($m->status !== Message::FAILED) {
            return $m;
        }

        if (($code = MessageLog::resendRefusal($m)) !== null) {
            throw new Refusal([$code, []]);
        }

        if (MetaTemplates::on()) {
            if ($m->provider_template === null) {
                throw new Refusal(['E-122', []]);   // written before the connection to Meta: it has no template there
            }
            // only one of two quick clicks takes the row
            $taken = Message::query()->whereKey($m->id)->where('status', Message::FAILED)
                ->update(['status' => Message::QUEUED, 'failure_reason' => null]);
            if ($taken) {
                Audit::log('resend', $m, [Audit::row('الحالة', 'فشلت', 'قيد الإرسال')]);
                SendWhatsApp::dispatch($m->id, $m->provider_template);
            }

            return $m->refresh();
        }

        try {
            $sent = $this->whatsapp->send($m->phone, $m->body, $m->body);
        } catch (WhatsAppSendFailed $e) {
            $m->forceFill(['attempts' => $m->attempts + 1, 'failure_reason' => 'رفض المزوّد الإرسال'])->save();

            throw $e;
        }

        $m->forceFill([
            'status' => Message::LOGGED,
            'attempts' => $m->attempts + 1,
            'failure_reason' => null,
            'provider_message_id' => $sent,
            'sent_at' => now(),
        ])->save();

        Audit::log('resend', $m, [Audit::row('الحالة', 'فشلت', 'أُرسلت')]);

        return $m;
    }

    /**
     * US-060 AC-5: a message the provider refused is logged «فشلت» with its reason, and N-22 goes to the booking's
     * follower and every active manager (AD), with a link that opens MSG-01 on that message. SendWhatsApp calls this.
     */
    public function recordFailure(Message $m, string $reason): void
    {
        $m->forceFill(['status' => Message::FAILED, 'failure_reason' => Str::limit($reason, 255, '')])->save();

        $booking = $m->booking_id ? Booking::query()->find($m->booking_id) : null;
        $to = User::query()->where('role', Role::AD->value)->where('is_active', true)->get();
        $follower = $booking?->responsible_user_id ? User::query()->find($booking->responsible_user_id) : null;
        if ($follower) {
            $to = $to->push($follower);
        }

        $vars = [
            'القالب' => MessageTemplate::query()->where('code', $m->template_code)->value('name') ?? $m->template_code,
            'المستلم' => MessageLog::recipientName($m),
        ];
        if ($booking) {
            $vars['رقم_الحجز'] = $booking->number;
        }

        Notices::send($to->unique('id'), 'N-22', $vars, route('msg01', ['message' => $m->id]));
    }

    /**
     * @param  list<string>  $secret  names of $vars that must never be stored
     * @return Message|null null when the template is switched off or rejected: nothing sent, nothing logged (SET-05)
     *
     * @throws NoWhatsAppNumber when the user has no number (E-722)
     */
    public function toUser(User $user, string $code, array $vars, array $secret = [], ?int $bookingId = null): ?Message
    {
        if (! $user->phone) {
            throw new NoWhatsAppNumber;
        }

        $template = MessageTemplates::approved($code);   // the approved text, even while a newer one waits (US-012)
        if ($template === null) {
            return null;
        }

        return $this->deliver([
            'template_code' => $code,
            'recipient_type' => 'user',
            'recipient_id' => $user->id,
            'phone' => $user->phone,
            'booking_id' => $bookingId,
        ], null, $template, $vars, $secret);
    }
}
