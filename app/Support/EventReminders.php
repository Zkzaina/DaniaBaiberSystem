<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\PersonType;
use App\Messaging\Messenger;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\Message;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * US-061-b · the event-day reminders (BR-122, BR-126, WF-97). From SET-07 event_reminder_time (Amman time), every
 * confirmed event of today sends:
 *  - N-08 to its customer, when the booking has one (WhatsApp; no number → the log line «لم تُرسل — لا يوجد رقم»);
 *  - N-09 to every freelancer assigned to it, with the role and the costume colour (internal users get none).
 *
 * Each (booking, recipient, code) is sent once: messages.reminder_key is unique (migration 2026_12_31_100019), so a
 * second run never sends again, even with no number. A template switched off in SET-05 logs nothing and sends nothing
 * (AC-2); the next run asks again, so a template switched back on the same day is caught up. Every send goes through
 * Messenger::toRecipient (US-090 service rules).
 */
final class EventReminders
{
    public const CUSTOMER = 'N-08';

    public const TEAM = 'N-09';

    /** Sends the reminders due at $now (Amman time). Returns how many reminders were logged in this run. */
    public static function runDue(CarbonImmutable $now): int
    {
        $now = $now->setTimezone(AmmanTime::ZONE);
        $at = Settings::get('event_reminder_time');

        if ($at === null || $now->format('H:i') < substr($at, 0, 5)) {
            return 0;
        }

        $count = 0;
        Booking::query()
            ->where('type', BookingType::Event)
            ->where('status', BookingStatus::Confirmed)
            ->whereDate('event_date', $now->toDateString())
            ->with(['customer', 'branch', 'assignments.freelancer', 'assignments.role', 'assignments.costumeColor'])
            ->orderBy('id')
            ->get()
            ->each(function (Booking $b) use (&$count) {
                $count += self::customerReminder($b);
                $count += self::teamReminders($b);
            });

        return $count;
    }

    private static function customerReminder(Booking $b): int
    {
        $customer = $b->customer;
        if ($customer === null) {
            return 0;
        }

        return self::send(self::CUSTOMER, $b, 'customer', $customer->id, $customer->whatsapp ?: $customer->phone, [
            'اسم_العميل' => (string) $customer->name,
            'الوقت' => self::time($b),
            'المكان' => (string) $b->venue,
            'واتساب_الفرع' => Phone::format($b->branch?->whatsapp ?: $b->branch?->phone),
        ]);
    }

    /** One N-09 per freelancer (the first of her assignments on the booking, the team's rule for one message). */
    private static function teamReminders(Booking $b): int
    {
        $count = 0;
        $seen = [];

        $b->assignments
            ->filter(fn (BookingAssignment $a) => $a->person_type === PersonType::Freelancer && $a->freelancer !== null)
            ->sortBy('id')
            ->each(function (BookingAssignment $a) use ($b, &$count, &$seen) {
                if (isset($seen[$a->freelancer_id])) {
                    return;
                }
                $seen[$a->freelancer_id] = true;

                // the colour is the text's last part: «لون اللباس: {اللون}.» with its own period, dropped when no colour
                $vars = [
                    'الوقت' => self::time($b),
                    'المكان' => (string) $b->venue,
                    'رابط_الخريطة' => (string) $b->map_url,
                    'الدور' => (string) ($a->role?->name ?? ''),
                ];
                if ($a->costumeColor !== null) {
                    $vars['اللون'] = $a->costumeColor->name.'.';
                }

                $count += self::send(self::TEAM, $b, 'freelancer', $a->freelancer->id, $a->freelancer->whatsapp, $vars);
            });

        return $count;
    }

    /** One reminder per booking and recipient: returns 1 when a message line was written (sent or «لم تُرسل»), else 0. */
    private static function send(string $code, Booking $b, string $type, int $recipientId, ?string $phone, array $vars): int
    {
        $day = $b->event_date?->toDateString() ?? $b->starts_at?->toDateString();   // a postponed event reminds again on its new day
        $key = $code.':'.$b->id.':'.$type.':'.$recipientId.($day ? ':'.$day : '');
        if (Message::query()->where('reminder_key', $key)->exists()) {
            return 0;
        }

        try {
            $message = app(Messenger::class)->toRecipient($type, $recipientId, $phone, $code, $vars, $b->id, eventDay: $day);
        } catch (UniqueConstraintViolationException) {
            // another run wrote the same reminder first: the unique key keeps it to one line
            return 0;
        }

        return $message === null ? 0 : 1;
    }

    private static function time(Booking $b): string
    {
        return $b->starts_at ? AmmanTime::time($b->starts_at->format('H:i')) : '';
    }
}
