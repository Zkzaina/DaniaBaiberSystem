<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\FineStatus;
use App\Enums\LineType;
use App\Enums\PayableStatus;
use App\Enums\PayableType;
use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Models\Booking;
use App\Models\BookingExternalPayment;
use App\Models\BookingFine;
use App\Models\BookingItem;
use App\Models\BookingPayment;
use App\Models\Payable;

/**
 * A booking's profit (BR-084, BKG-07 #22 «التفاصيل»): final price + active fines − (team payables + external payments +
 * external stock cost + product cost + loyalty points used, BR-198). The security deposit stays outside (OQ-01, UC-14).
 * - Cancelled payables and cancelled payment entries do not count.
 * - A supplier item or an external payment with no payable yet (a draft's) counts its own cost; once the booking is
 *   confirmed its payable counts instead, so nothing is counted twice.
 * - A product line counts the cost kept on it at the confirmation (ConfirmationEffects); before it, the average cost of now.
 *
 * forMany() reads a list with the same few queries whatever its length (NFR-02): the reports and the export use it.
 */
final class BookingProfit
{
    /** @return array{price: int, fines: int, team: int, extpay: int, ext: int, prod: int, pts: int, total: int} */
    public static function of(Booking $b): array
    {
        return self::forMany([$b])[$b->id];
    }

    /**
     * A cancelled booking has no profit to show: it did not take place, and what was paid became the customer's credit
     * or stayed as revenue (BookingCancellation). The reports already leave it out (BookingAgenda::counted). So BKG-07
     * prints «—» with no «التفاصيل», and its cell in the Excel file of BKG-01 is empty (Zeina, 01-01-2027).
     */
    public static function shown(Booking $b): bool
    {
        return $b->status !== BookingStatus::Cancelled;
    }

    /** «الربح» as a screen prints it: the amount, or «—» for a cancelled booking. */
    public static function text(Booking $b, int $fils): string
    {
        return self::shown($b) ? Money::format($fils) : '—';
    }

    /**
     * @param  iterable<Booking>  $bookings
     * @return array<int, array{price: int, fines: int, team: int, extpay: int, ext: int, prod: int, pts: int, total: int}> by booking id
     */
    public static function forMany(iterable $bookings): array
    {
        $out = [];
        foreach (collect($bookings)->chunk(1000) as $chunk) {
            $out += self::chunk($chunk);
        }

        return $out;
    }

    private static function chunk($bookings): array
    {
        $ids = $bookings->map(fn (Booking $b) => (int) $b->id)->all();
        $sums = fn ($query, string $sum, string $id = 'booking_id') => $query->whereIn($id, $ids)->groupBy($id)
            ->selectRaw($id.' AS bid, '.$sum.' AS s')->toBase()->pluck('s', 'bid');

        $payables = Payable::query()->whereIn('booking_id', $ids)->where('status', '!=', PayableStatus::Cancelled->value)
            ->selectRaw('booking_id AS bid, type AS t, SUM(amount_fils) AS s')->groupBy('booking_id', 'type')->toBase()->get()->groupBy('bid');
        $fines = $sums(BookingFine::query()->where('status', FineStatus::Active->value), 'SUM(amount_fils)');
        $external = $sums(BookingExternalPayment::query()->whereNull('payable_id'), 'SUM(amount_fils)');
        $supplier = $sums(BookingItem::query()->where('line_type', LineType::ExternalItem->value)->whereNull('payable_id'), 'SUM(COALESCE(cost_fils, 0) * qty)');
        $products = $sums(BookingItem::query()->leftJoin('products', 'products.id', '=', 'booking_items.ref_id')
            ->where('booking_items.line_type', LineType::Product->value),
            'SUM(COALESCE(booking_items.cost_fils, products.avg_cost_fils * booking_items.qty, 0))', 'booking_items.booking_id');
        $points = $sums(BookingPayment::query()->where('method', PaymentMethod::LoyaltyPoints->value)
            ->whereHas('transaction', fn ($t) => $t->where('status', '!=', TransactionStatus::Cancelled->value)), 'SUM(amount_fils)');

        $out = [];
        foreach ($bookings as $b) {
            $id = (int) $b->id;
            $of = $payables->get($id, collect());
            $sum = fn (PayableType ...$types) => (int) $of->whereIn('t', array_map(fn (PayableType $t) => $t->value, $types))->sum('s');
            $row = [
                'price' => (int) $b->final_price_fils,
                'fines' => (int) ($fines[$id] ?? 0),
                'team' => $sum(PayableType::Freelancer, PayableType::UserAssignment),
                'extpay' => $sum(PayableType::ExternalPayment) + (int) ($external[$id] ?? 0),
                'ext' => $sum(PayableType::ExternalStock) + (int) ($supplier[$id] ?? 0),
                'prod' => (int) ($products[$id] ?? 0),
                'pts' => (int) ($points[$id] ?? 0),
            ];
            $row['total'] = $row['price'] + $row['fines'] - $row['team'] - $row['extpay'] - $row['ext'] - $row['prod'] - $row['pts'];
            $out[$id] = $row;
        }

        return $out;
    }
}
