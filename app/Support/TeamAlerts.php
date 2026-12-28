<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\ConfirmationStatus;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * US-091 · the 48-hour team alerts (BR-045, BR-055, WF-97), checked every hour by the scheduler:
 *  - N-19 to the follower and every active manager, for a confirmed event that starts inside the window and has no
 *    assignment at all (drafts, cancelled bookings and bookings postponed without a date are left out, as they have no
 *    confirmed start);
 *  - N-20 to the follower only, once per unconfirmed assignment of a confirmed event inside the window; it opens the
 *    «الفريق» tab of BKG-07.
 *
 * The window is SET-07 alert_hours (1 to 168, default 48), read at each run, so a change applies at the next check
 * (AC-4). Both notices are in-app only: they do not go through WhatsApp or the US-090 service. Each alert is written
 * once per recipient: Notices::send keeps a unique dedupe key, so an hourly run never repeats it (AC-3).
 */
final class TeamAlerts
{
    public const NO_TEAM = 'N-19';

    public const UNCONFIRMED = 'N-20';

    /** Runs one check at $now (Amman time). Returns how many notices were written in this run. */
    public static function runDue(CarbonImmutable $now): int
    {
        $now = $now->setTimezone(AmmanTime::ZONE);
        $until = $now->addHours(max(1, Settings::int('alert_hours')));

        $count = 0;
        Booking::query()
            ->where('type', BookingType::Event->value)
            ->where('status', BookingStatus::Confirmed->value)
            ->whereNotNull('starts_at')
            ->where('starts_at', '>=', $now)
            ->where('starts_at', '<=', $until)
            ->with(['responsible', 'assignments.freelancer', 'assignments.user', 'assignments.role'])
            ->orderBy('id')
            ->get()
            ->each(function (Booking $b) use ($now, &$count) {
                $count += $b->assignments->isEmpty()
                    ? self::noTeam($b, $now)
                    : self::unconfirmed($b);
            });

        return $count;
    }

    /** N-19: the follower and every active manager, once each. */
    private static function noTeam(Booking $b, CarbonImmutable $now): int
    {
        $vars = [
            'رقم_الحجز' => (string) $b->number,
            'الساعات' => (string) self::hoursLeft($b, $now),
        ];

        return Notices::send(self::recipients($b), self::NO_TEAM, $vars, route('bkg07', $b->id), null, 'N-19|booking:'.$b->id.'|'.$b->starts_at->toDateString());
    }

    /** N-20: the follower only, for each assignment still unconfirmed. */
    private static function unconfirmed(Booking $b): int
    {
        if ($b->responsible === null) {
            return 0;
        }

        $count = 0;
        $b->assignments
            ->filter(fn (BookingAssignment $a) => $a->confirmation_status === ConfirmationStatus::Unconfirmed)
            ->each(function (BookingAssignment $a) use ($b, &$count) {
                $vars = [
                    'الاسم' => (string) self::personName($a),
                    'الدور' => (string) ($a->role?->name ?? ''),
                    'رقم_الحجز' => (string) $b->number,
                    'التاريخ' => AmmanTime::date($b->event_date ?? $b->starts_at),
                ];

                $count += Notices::send($b->responsible, self::UNCONFIRMED, $vars, route('bkg07', $b->id).'?tab=team', null,
                    'N-20|assignment:'.$a->id.'|'.$b->starts_at->toDateString());
            });

        return $count;
    }

    /** The follower and every active manager (AD), each once. */
    private static function recipients(Booking $b): Collection
    {
        $managers = User::query()->where('role', Role::AD->value)->where('is_active', true)->get();

        return collect($b->responsible ? [$b->responsible] : [])
            ->merge($managers)
            ->unique('id')
            ->values();
    }

    /** The whole hours left until the start, rounded down (Asia/Amman; team review 22-12-2026). */
    private static function hoursLeft(Booking $b, CarbonImmutable $now): int
    {
        return intdiv(max(0, $b->starts_at->getTimestamp() - $now->getTimestamp()), 3600);
    }

    private static function personName(BookingAssignment $a): ?string
    {
        return $a->user?->name ?? $a->freelancer?->name;
    }
}
