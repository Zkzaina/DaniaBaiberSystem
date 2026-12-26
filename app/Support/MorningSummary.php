<?php

namespace App\Support;

use App\Enums\Role;
use App\Messaging\Messenger;
use App\Models\Booking;
use App\Models\Notification;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * N-13 · the morning summary (US-061-a, BR-113, WF-97). Every active staff member (EM) gets one summary a day, in the app
 * and on WhatsApp, from SET-07 morning_summary_time, when she has bookings today or something to follow up (DSH-02).
 *
 * The job runs every minute (routes/console.php). At or after the time it looks at each user once a day: the row
 * (user, N-13, day) is unique, so two runs never send twice (AC-3), and a server that was down at the time sends the
 * summary when it is back (team review). A user with nothing to say gets no summary (AC-2).
 *
 * Only EM for now: the text for a manager (AD) is not approved yet (team review: ask before building the AD part).
 */
final class MorningSummary
{
    public const CODE = 'N-13';

    /** Sends the summaries that are due at $now (Amman time). Returns how many users got one in the app. */
    public static function runDue(CarbonImmutable $now): int
    {
        $now = $now->setTimezone(AmmanTime::ZONE);
        $at = Settings::get('morning_summary_time');

        if ($at === null || $now->format('H:i') < substr($at, 0, 5)) {
            return 0;
        }

        $sent = 0;
        User::query()->where('role', Role::EM)->where('is_active', true)->orderBy('id')->get()
            ->each(function (User $user) use ($now, &$sent) {
                if (self::sendFor($user, $now)) {
                    $sent++;
                }
            });

        return $sent;
    }

    /**
     * Decides the summary of one user for the day of $now and sends it when there is something to say.
     * The claim row, the in-app notice and the outcome are written in one transaction, so a failure leaves nothing
     * behind and the next run tries again. WhatsApp goes out after the commit, like the other notices.
     */
    public static function sendFor(User $user, CarbonImmutable $now): bool
    {
        $now = $now->setTimezone(AmmanTime::ZONE);
        $day = $now->toDateString();

        $vars = DB::transaction(function () use ($user, $now, $day) {
            $claimed = DB::table('morning_summaries')->insertOrIgnore([
                'user_id' => $user->id, 'code' => self::CODE, 'day' => $day, 'outcome' => 'nothing',
                'created_at' => $now->toDateTimeString(),
            ]);

            if ($claimed === 0) {
                return null;   // already decided today
            }

            $counts = self::counts($user, $now);
            if ($counts['today'] === 0 && $counts['follow'] === 0) {
                return null;   // nothing today and nothing to follow up: no summary (AC-2)
            }

            $vars = [
                'الاسم' => $user->name,
                'العدد' => $counts['today'],
                'عدد_المتابعة' => $counts['follow'],
                'رابط_يومي' => route('dsh02'),
            ];

            Notification::create([
                'user_id' => $user->id,
                'code' => self::CODE,
                'text' => Messenger::text(self::CODE, $vars),
                'link' => route('dsh02'),
            ]);

            DB::table('morning_summaries')
                ->where(['user_id' => $user->id, 'code' => self::CODE, 'day' => $day])
                ->update(['outcome' => 'sent']);

            return $vars;
        });

        if ($vars === null) {
            return false;
        }

        // no number: the log gets «لم تُرسل — لا يوجد رقم» and the in-app notice stays (review change)
        app(Messenger::class)->toRecipient('user', $user->id, $user->phone, self::CODE, $vars);

        return true;
    }

    /**
     * The two figures of the text: the bookings of «حجوزاتي» dated today that count (no draft, no cancelled), and the
     * DSH-02 «تحتاج متابعة» entries (BookingAgenda::followUps, the same rule as the card).
     *
     * @return array{today: int, follow: int}
     */
    public static function counts(User $user, CarbonImmutable $now): array
    {
        $today = $now->setTimezone(AmmanTime::ZONE)->startOfDay();

        $todayCount = BookingAgenda::between(
            BookingAgenda::counted(BookingAgenda::mine(Booking::query(), $user->id)),
            $today,
            $today,
        )->count();

        return ['today' => $todayCount, 'follow' => count(BookingAgenda::followUps($user->id))];
    }
}
