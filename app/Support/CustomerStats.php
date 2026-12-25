<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\CreditDirection;
use App\Enums\TransactionStatus;
use App\Models\Booking;
use App\Models\Customer;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * A customer's figures in one place (US-020, CUS-01 and CUS-03), as the prototype counts them:
 * - bookings counted: not drafts, not cancelled (gap log CUS-01); their number, the sum of their final prices,
 *   the date of the last one, and whether one is still to come;
 * - paid: the booking payments whose entry is not cancelled; remaining: per booking, price − paid, never below 0
 *   (fines join with US-039);
 * - credit: the sum of the credit book (BR-080), never negative.
 * Lists use grouped subqueries joined once, so sorting and paging on these figures stay fast (NFR-01).
 */
final class CustomerStats
{
    /** Booking statuses that do not count. */
    public const NOT_COUNTED = [BookingStatus::Draft, BookingStatus::Cancelled];

    /** Customers with bookings_count, bookings_sum_fils, last_booking_at and credit_fils. */
    public static function query(): Builder
    {
        return Customer::query()
            ->select('customers.*')
            ->selectRaw('COALESCE(bs.bookings_count, 0) AS bookings_count')
            ->selectRaw('COALESCE(bs.bookings_sum_fils, 0) AS bookings_sum_fils')
            ->selectRaw('bs.last_booking_at AS last_booking_at')
            ->selectRaw('GREATEST(COALESCE(cl.credit_fils, 0), 0) AS credit_fils')
            ->leftJoinSub(self::bookingTotals(), 'bs', 'bs.customer_id', '=', 'customers.id')
            ->leftJoinSub(self::creditTotals(), 'cl', 'cl.customer_id', '=', 'customers.id');
    }

    /** «له رصيد دائن» on a query from query(). */
    public static function whereHasCredit(Builder $query): void
    {
        $query->whereRaw('COALESCE(cl.credit_fils, 0) > 0');
    }

    /** «له حجوزات قادمة»: a counted booking from today on. */
    public static function whereHasUpcoming(Builder $query): void
    {
        $query->whereExists(fn (QueryBuilder $q) => self::counted($q->from('bookings'))
            ->whereColumn('bookings.customer_id', 'customers.id')
            ->where('bookings.starts_at', '>=', CarbonImmutable::now(AmmanTime::ZONE)->startOfDay()));
    }

    /** The figures of one customer (CUS-03). */
    public static function for(Customer $customer): array
    {
        $bookings = Booking::query()->where('customer_id', $customer->id)
            ->whereNotIn('status', array_map(fn ($s) => $s->value, self::NOT_COUNTED))
            ->get(['id', 'final_price_fils', 'starts_at']);

        $paid = self::paidByBooking($bookings->pluck('id')->all());

        $remaining = 0;
        foreach ($bookings as $b) {
            $remaining += max(0, (int) $b->final_price_fils - ($paid[$b->id] ?? 0));
        }

        return [
            'count' => $bookings->count(),
            'sum' => (int) $bookings->sum('final_price_fils'),
            'paid' => array_sum($paid),
            'remaining' => $remaining,
            'credit' => self::credit($customer),
            'points' => LoyaltyPoints::signedBalanceOf($customer->id),   // negative when a cancelled payment took back more (BR-197)
            'rating' => null, // average rating: reviews come with US-069
        ];
    }

    /** The credit balance: the sum of the book, never below 0 (BR-080). */
    public static function credit(Customer $customer): int
    {
        return max(0, (int) self::creditTotals()->where('customer_id', $customer->id)->first()?->credit_fils);
    }

    /** @param  list<int>  $bookingIds  @return array<int, int> booking id => paid fils */
    public static function paidByBooking(array $bookingIds): array
    {
        if ($bookingIds === []) {
            return [];
        }

        return DB::table('booking_payments')
            ->join('transactions', 'transactions.id', '=', 'booking_payments.transaction_id')
            ->whereIn('booking_payments.booking_id', $bookingIds)
            ->where('transactions.status', '!=', TransactionStatus::Cancelled->value)
            ->whereNull('transactions.deleted_at')
            ->groupBy('booking_payments.booking_id')
            ->selectRaw('booking_payments.booking_id, SUM(booking_payments.amount_fils) AS paid')
            ->pluck('paid', 'booking_id')->map(fn ($v) => (int) $v)->all();
    }

    private static function bookingTotals(): QueryBuilder
    {
        return self::counted(DB::table('bookings'))
            ->whereNotNull('customer_id')
            ->groupBy('customer_id')
            ->selectRaw('customer_id, COUNT(*) AS bookings_count, SUM(final_price_fils) AS bookings_sum_fils, MAX(starts_at) AS last_booking_at');
    }

    private static function creditTotals(): QueryBuilder
    {
        return DB::table('customer_credit_ledger')
            ->groupBy('customer_id')
            ->selectRaw('customer_id, SUM(CASE WHEN direction = ? THEN amount_fils ELSE -amount_fils END) AS credit_fils', [CreditDirection::In->value]);
    }

    private static function counted(QueryBuilder $q): QueryBuilder
    {
        return $q->whereNull('bookings.deleted_at')
            ->whereNotIn('bookings.status', array_map(fn ($s) => $s->value, self::NOT_COUNTED));
    }
}
