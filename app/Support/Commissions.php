<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\CommissionKind;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\Commission;
use App\Models\PayrollSheet;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * COM-01 (US-081): the monthly commissions and henna shares. The one place for what the screen and its export show.
 *
 * Writing is elsewhere: ConfirmationEffects writes the commission line on confirmation (the creator is the owner,
 * team decision 1), HennaShare writes the henna share per day, BookingCancellation writes the reversal. This class
 * only reads, so the figures always match the lines.
 *  - sales: the final price of the owner's event bookings that are not cancelled (commission lines);
 *  - commission: the commission lines and the adjustment lines of the month (cancellations, A-90);
 *  - henna: the henna share lines of the month (BR-151, KPI-11).
 */
final class Commissions
{
    /** The status of a salary statement that has been paid (US-082 screen). */
    public const PAID = 'paid';

    public static function currentMonth(): string
    {
        return CarbonImmutable::now(AmmanTime::ZONE)->format('Y-m');
    }

    /** «YYYY-MM» with a real month number, or null. */
    public static function parseMonth(?string $month): ?string
    {
        return $month !== null && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1 ? $month : null;
    }

    /** «Y-m» strings compare in date order. */
    public static function isFuture(string $month): bool
    {
        return $month > self::currentMonth();
    }

    public static function shift(string $month, int $months): string
    {
        return CarbonImmutable::createFromFormat('Y-m-d', $month.'-01', AmmanTime::ZONE)
            ->addMonthsNoOverflow($months)->format('Y-m');
    }

    /** A month is paid for a staff member once her payroll sheet for it is paid (A-90): its lines are then not changed. */
    public static function isPaid(int $userId, string $month): bool
    {
        return PayrollSheet::query()->where('user_id', $userId)->where('month', $month)->where('status', self::PAID)->exists();
    }

    /** The month a new line goes to: this one, or the next that is not paid (A-90: a paid statement never changes). */
    public static function openMonth(int $userId): string
    {
        $month = self::currentMonth();
        while (self::isPaid($userId, $month)) {
            $month = self::shift($month, 1);
        }

        return $month;
    }

    /** The label of a salary statement's state on COM-01 («حالة الكشف»). */
    public static function statusLabel(?string $status): string
    {
        return $status === self::PAID ? 'مصروف' : 'مفتوح';
    }

    /**
     * The COM-01 rows of a month. $ownerId limits the rows to one staff member (EM, A-11); the filters are only
     * passed for SA and AD.
     *
     * @return Collection<int, array{user: User, count: int, sales: int, commission: int, henna: int, total: int, status: string}>
     */
    public static function rows(string $month, ?int $ownerId = null, ?int $branchId = null, bool $withInactive = false, string $search = ''): Collection
    {
        $users = User::query()
            ->where(fn ($q) => $q->where('role', Role::EM->value)
                ->orWhereIn('id', Commission::query()->where('month', $month)->select('user_id')))
            ->orderBy('name');

        if ($ownerId !== null) {
            $users->whereKey($ownerId);
        }
        if ($branchId !== null) {
            $users->where('branch_id', $branchId);
        }
        if (! $withInactive) {
            $users->where('is_active', true);
        }

        $people = $users->get();
        if ($search !== '') {
            $needle = ArabicSearch::fold($search);
            $people = $people->filter(fn (User $u) => str_contains(ArabicSearch::fold($u->name), $needle))->values();
        }

        $ids = $people->modelKeys();
        $lines = Commission::query()->where('month', $month)->whereIn('user_id', $ids)
            ->with('booking:id,status')->get()->groupBy('user_id');
        $sheets = PayrollSheet::query()->where('month', $month)->whereIn('user_id', $ids)->pluck('status', 'user_id');

        return $people->map(function (User $u) use ($lines, $sheets) {
            $mine = $lines->get($u->id, collect());
            $counted = $mine->filter(fn (Commission $c) => $c->kind === CommissionKind::Commission
                && $c->booking !== null && $c->booking->status !== BookingStatus::Cancelled);
            $commission = self::sumOf($mine, [CommissionKind::Commission, CommissionKind::Adjustment]);
            $henna = self::sumOf($mine, [CommissionKind::Henna]);

            return [
                'user' => $u,
                'count' => $counted->pluck('booking_id')->unique()->count(),
                'sales' => (int) $counted->sum('base_fils'),
                'commission' => $commission,
                'henna' => $henna,
                'total' => $commission + $henna,
                'status' => self::statusLabel($sheets->get($u->id)),
            ];
        });
    }

    /** The commission and adjustment lines of one staff member for a month, oldest first. */
    public static function lines(int $userId, string $month): Collection
    {
        return Commission::query()->where('user_id', $userId)->where('month', $month)
            ->whereIn('kind', [CommissionKind::Commission->value, CommissionKind::Adjustment->value])
            ->with('booking:id,number,event_date,status')
            ->orderBy('source_date')->orderBy('id')->get();
    }

    /**
     * The henna share lines of one staff member for a month, one per day, with the number of her henna bookings
     * on that day (not cancelled).
     *
     * @return Collection<int, array{day: string, count: int, total: int, rate: int, share: int}>
     */
    public static function hennaDays(int $userId, string $month): Collection
    {
        return Commission::query()->where('user_id', $userId)->where('month', $month)
            ->where('kind', CommissionKind::Henna->value)
            ->orderBy('source_date')->get()
            ->map(fn (Commission $c) => [
                'day' => $c->source_date->toDateString(),
                'count' => Booking::query()->where('type', BookingType::Henna->value)
                    ->where('created_by', $userId)->whereDate('event_date', $c->source_date)
                    ->where('status', '!=', BookingStatus::Cancelled->value)->count(),
                'total' => (int) $c->base_fils,
                'rate' => (int) $c->rate,
                'share' => (int) $c->amount_fils,
            ]);
    }

    /** «العمولة حتى اليوم» on DSH-02 (US-081, US-063 AC-4): the commission and adjustment lines of this month. */
    public static function earnedSoFar(int $userId, string $month): int
    {
        return self::sumOf(
            Commission::query()->where('user_id', $userId)->where('month', $month)->get(),
            [CommissionKind::Commission, CommissionKind::Adjustment],
        );
    }

    /** @param  list<CommissionKind>  $kinds */
    private static function sumOf(Collection $lines, array $kinds): int
    {
        return (int) $lines->filter(fn (Commission $c) => in_array($c->kind, $kinds, true))->sum('amount_fils');
    }
}
