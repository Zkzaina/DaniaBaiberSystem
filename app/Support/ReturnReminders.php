<?php

namespace App\Support;

use App\Enums\BookingType;
use App\Enums\Role;
use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Models\User;
use App\Models\WarehouseTask;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * N-26 · the returns still «بانتظار الإرجاع» the morning after (US-057, BR-063, WF-97): one notice in the app to every
 * active warehouse user, from SET-07 morning_summary_time, with the number of them. It opens WH-01.
 *
 * - The day of a return is the event's own day, also when the event ended after midnight; for a rental, the return's day.
 * - A return brings one reminder, not one every morning (team decision 13): N-26 goes out when there is a return he was not
 *   told about yet, one whose day has passed since the last morning this was looked at, or whose booking was written down
 *   after its day (C-109). A day the server was down is caught up that way. Its number counts every return still awaiting
 *   from before today, the ones he was told about included: it is what WH-01 shows him.
 * - Never twice on the same day: one row for each user, code and day in morning_summaries, as N-13 (US-061-a).
 */
final class ReturnReminders
{
    public const CODE = 'N-26';

    /** When the day of a return was: a rental's own day is its hand-over, so its return is looked at instead. */
    private const DAY = 'CASE WHEN bookings.type = ? THEN warehouse_tasks.due_at ELSE bookings.list_at END';

    /** Sends the reminders due at $now. Returns how many users got one. */
    public static function runDue(CarbonImmutable $now): int
    {
        $now = $now->setTimezone(AmmanTime::ZONE);
        $at = Settings::get('morning_summary_time');
        if ($at === null || $now->format('H:i') < substr($at, 0, 5)) {
            return 0;
        }

        return User::query()->where('role', Role::WH->value)->where('is_active', true)->orderBy('id')->get()
            ->filter(fn (User $keeper) => self::sendFor($keeper, $now))->count();
    }

    /** One user's reminder for the day of $now; the row of the day and the notice are written together. */
    private static function sendFor(User $keeper, CarbonImmutable $now): bool
    {
        $today = $now->startOfDay();

        return DB::transaction(function () use ($keeper, $now, $today) {
            $mornings = fn () => DB::table('morning_summaries')->where(['user_id' => $keeper->id, 'code' => self::CODE]);
            $last = $mornings()->where('day', '<', $today->toDateString())->orderByDesc('day')->first(['day', 'created_at']);
            $first = DB::table('morning_summaries')->insertOrIgnore([
                'user_id' => $keeper->id, 'code' => self::CODE, 'day' => $today->toDateString(), 'outcome' => 'nothing', 'created_at' => $now->toDateTimeString(),
            ]);
            if ($first === 0) {
                return false;   // looked at already today
            }

            $new = self::before($today);
            if ($last !== null) {
                $new->where(fn (Builder $q) => $q->whereRaw(self::DAY.' >= ?', [BookingType::Rental->value, $last->day])
                    ->orWhere('warehouse_tasks.created_at', '>', $last->created_at));
            }
            if ($new->doesntExist()) {
                return false;
            }

            Notices::send($keeper, self::CODE, ['العدد' => self::before($today)->count()], route('wh01'));
            $mornings()->where('day', $today->toDateString())->update(['outcome' => 'sent']);

            return true;
        });
    }

    /** The returns still awaiting whose day was before $today. */
    private static function before(CarbonImmutable $today): Builder
    {
        return WarehouseTask::query()->join('bookings', 'bookings.id', '=', 'warehouse_tasks.booking_id')
            ->where('warehouse_tasks.type', WarehouseTaskType::Return->value)
            ->where('warehouse_tasks.status', WarehouseTaskStatus::Awaiting->value)
            ->whereRaw(self::DAY.' < ?', [BookingType::Rental->value, $today]);
    }
}
