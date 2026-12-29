<?php

namespace App\Support;

use App\Enums\CreditDirection;
use App\Enums\FineStatus;
use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use App\Models\Booking;
use App\Models\BookingFine;
use App\Models\BookingPayment;
use App\Models\CreditEntry;
use App\Models\User;

/**
 * What a customer paid above her booking's total, after its price went down (a wedding of 600 that became a graduation
 * of 62), moves to her credit (BR-080): 600 − 62 = 538. The one place that moves it.
 *
 * - The payments, their revenue entries and the boxes are not touched: only the booking's paid amount goes down
 *   (BookingBalance::paid), so the same money never counts on the booking and in the credit.
 * - With no customer on the booking it stays as revenue (A-13). Money paid with loyalty points never becomes credit (A-105).
 * - A price that goes up again takes nothing from the credit: she pays the remaining, also with «رصيد العميل».
 */
final class BookingDifference
{
    /** The amount that would move now, for the price and the customer the model holds (saved or not). */
    public static function of(Booking $b): int
    {
        if (! $b->customer_id) {
            return 0;
        }
        $paid = BookingBalance::paid($b);
        $points = BookingBalance::paidBy($b, PaymentMethod::LoyaltyPoints);

        return max(0, min($paid - BookingBalance::due($b), $paid - $points));
    }

    /** The line of the audit trail and of «مراجعة التغييرات», as a cancellation writes it. @return list<array> */
    public static function rows(Booking $b): array
    {
        $fils = self::of($b);

        return $fils > 0 ? [Audit::row('رصيد العميل', Audit::NONE, '+ '.Money::format($fils))] : [];
    }

    /** Moves it, inside the transaction that changed the booking. */
    public static function move(Booking $b, ?User $by): void
    {
        $fils = self::of($b);
        if ($fils === 0) {
            return;
        }
        CreditEntry::create([
            'customer_id' => $b->customer_id, 'booking_id' => $b->id, 'direction' => CreditDirection::In,
            'amount_fils' => $fils, 'note' => 'فرق سعر الحجز '.$b->number, 'is_difference' => true, 'created_by' => $by?->id,
        ]);
        BookingBalance::refresh($b);
    }

    /**
     * A payment cancelled in FIN-01 whose money had moved to the credit: it was never received, so it leaves the credit too.
     * A payment made after the move, one of a fine still due or a points payment never gave anything to it.
     *
     * @return list<array> the audit rows
     */
    public static function paymentCancelled(BookingPayment $p, User $by): array
    {
        if (($p->kind === PaymentKind::Fine && BookingFine::query()->where('booking_id', $p->booking_id)->where('status', FineStatus::Active->value)->exists())
            || $p->method === PaymentMethod::LoyaltyPoints) {
            return [];
        }
        $lines = CreditEntry::query()->where('booking_id', $p->booking_id)->where('is_difference', true)->latest('id')->get();
        $given = $lines->filter(fn (CreditEntry $e) => $e->direction === CreditDirection::In && $e->created_at >= $p->created_at);
        $left = (int) $p->amount_fils;
        $rows = [];
        // the booking may have had another customer when an earlier price went down: each gives back only what she got here
        foreach ($given->pluck('customer_id')->unique() as $customer) {
            $fils = min($left, (int) $lines->where('customer_id', $customer)->sum(fn (CreditEntry $e) => $e->signedFils()));
            if ($fils <= 0) {
                continue;
            }
            $left -= $fils;
            CreditEntry::create([
                'customer_id' => $customer, 'booking_id' => $p->booking_id, 'direction' => CreditDirection::Out,
                'amount_fils' => $fils, 'payment_id' => $p->id, 'note' => 'خصم بعد إلغاء دفعة', 'is_difference' => true, 'created_by' => $by->id,
            ]);
            $rows[] = Audit::row('رصيد العميل', Audit::NONE, '− '.Money::format($fils));
        }

        return $rows;
    }
}
