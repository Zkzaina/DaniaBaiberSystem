<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\FineStatus;
use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Models\Booking;
use App\Models\BookingFine;
use App\Models\BookingPayment;
use App\Models\CreditEntry;

/**
 * A booking's money (BKG-07 rule 2, A-49): total due = final price + active fines; paid = the customer payments
 * whose revenue entry is not cancelled (pending or confirmed), less what moved to her credit when the price went down
 * (BookingDifference); remaining = total due − paid, never below 0.
 * Fines join with US-039 (activeFines).
 */
final class BookingBalance
{
    public static function paid(Booking $b): int
    {
        return (int) $b->payments()
            ->whereHas('transaction', fn ($t) => $t->where('status', '!=', TransactionStatus::Cancelled->value))
            ->sum('amount_fils') - self::moved($b->id);
    }

    /** The payments not cancelled of one method. */
    public static function paidBy(Booking $b, PaymentMethod $method): int
    {
        return (int) $b->payments()->where('method', $method->value)
            ->whereHas('transaction', fn ($t) => $t->where('status', '!=', TransactionStatus::Cancelled->value))
            ->sum('amount_fils');
    }

    /** What moved from the booking to the customer's credit after its price went down; with a payment, before that payment. */
    public static function moved(int $bookingId, ?BookingPayment $before = null): int
    {
        return (int) CreditEntry::query()->where('booking_id', $bookingId)->where('is_difference', true)
            ->when($before, fn ($q) => $q->where('created_at', '<', $before->created_at)
                ->where('created_at', '<=', $before->paid_at->copy()->endOfMinute()))   // a payment dated earlier comes before the move
            ->get()->sum(fn (CreditEntry $e) => $e->signedFils());
    }

    /**
     * «المدفوع حتى هذه الدفعة» on a receipt (DOC-02, US-053): the payments not cancelled, in time order (paid_at, then
     * id), up to and including this one. A cancelled payment does not count itself.
     */
    public static function paidUpTo(BookingPayment $p): int
    {
        return (int) BookingPayment::query()->where('booking_id', $p->booking_id)
            ->whereHas('transaction', fn ($t) => $t->where('status', '!=', TransactionStatus::Cancelled->value))
            ->where(fn ($q) => $q->where('paid_at', '<', $p->paid_at)
                ->orWhere(fn ($q) => $q->where('paid_at', $p->paid_at)->where('id', '<=', $p->id)))
            ->sum('amount_fils') - self::moved($p->booking_id, $p);
    }

    /** Active fines on the booking (US-039): the amounts that count in the total due and in the profit (BR-084). */
    public static function activeFines(Booking $b): int
    {
        return (int) BookingFine::query()->where('booking_id', $b->id)
            ->where('status', FineStatus::Active->value)->sum('amount_fils');
    }

    public static function due(Booking $b): int
    {
        return (int) $b->final_price_fils + self::activeFines($b);
    }

    public static function remaining(Booking $b): int
    {
        return max(0, self::due($b) - self::paid($b));
    }

    /**
     * A cancelled booking owes nothing: what was paid became the customer's credit or stayed as revenue
     * (BookingCancellation). So no screen and no export prints a «المتبقي» for it (Zeina, 01-01-2027). The stored
     * remaining_fils is not changed; whatever counts or adds up remaining leaves cancelled bookings out.
     */
    public static function showsRemaining(Booking $b): bool
    {
        return $b->status !== BookingStatus::Cancelled;
    }

    /** «المتبقي» as a screen prints it: the amount (the stored one unless another is given), or «—» for a cancelled booking. */
    public static function remainingText(Booking $b, ?int $fils = null): string
    {
        return self::showsRemaining($b) ? Money::format($fils ?? (int) $b->remaining_fils) : '—';
    }

    /**
     * Keeps bookings.paid_fils (and so the stored remaining_fils of BKG-01) in step after a payment is recorded,
     * cancelled or moved to credit. A plain update: it is not an edit of the booking and does not change its version.
     */
    public static function refresh(Booking $b): void
    {
        $paid = self::paid($b);
        $fines = self::activeFines($b);
        Booking::query()->whereKey($b->getKey())->update(['paid_fils' => $paid, 'fines_fils' => $fines]);
        $b->setRawAttributes(array_merge($b->getAttributes(), ['paid_fils' => $paid, 'fines_fils' => $fines]), true);
    }
}
