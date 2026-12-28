<?php

namespace App\Support;

use App\Enums\PaymentMethod;
use App\Enums\PointsKind;
use App\Enums\TransactionStatus;
use App\Models\BookingPayment;
use App\Models\Customer;
use App\Models\PointsEntry;
use App\Models\Transaction;
use App\Models\User;

/**
 * What a cancellation takes back from loyalty points (US-086-a; BR-197, A-105, W-127).
 *
 * - A cancelled qualifying payment (cash, CliQ or bank) takes back the points its booking still holds beyond what the
 *   payments still standing earn: (earned − taken back before) − floor(confirmed qualifying fils ÷ earn amount) (team review). The earn
 *   amount is the snapshot on the booking's latest earned line, until the team says otherwise (team review). The
 *   points go to the customer on that line, and the points can go negative (BR-197).
 * - A cancelled points payment gives back exactly the points it used (booking_payments.points_used), as «إعادة بعد
 *   إلغاء دفعة» (team review, A-105).
 * - A booking cancellation gives its points payments back itself (BookingCancellation). A later cancellation of one
 *   of those payments' entries gives nothing back twice: returnOf() checks for that line first.
 *
 * RevenueEntries::cancel() calls cancelled() inside its transaction; the FIN-01 window asks warning() first, for W-127.
 */
final class LoyaltyReversals
{
    /**
     * The points a cancellation of this payment takes back, given the booking's confirmed qualifying fils as they are
     * after the cancellation; null when none.
     *
     * @return array{customer_id: int, points: int, earn: int}|null
     */
    public static function deduction(BookingPayment $payment, int $qualifyingAfter): ?array
    {
        if ($payment->booking_id === null) {
            return null;
        }

        $earned = PointsEntry::query()->where('booking_id', $payment->booking_id)
            ->where('kind', PointsKind::Earned->value)->orderBy('id')->get();
        $last = $earned->last();
        if ($last === null || (int) $last->earn_amount_fils <= 0) {
            return null;
        }

        $earn = (int) $last->earn_amount_fils;
        $target = intdiv(max(0, $qualifyingAfter), $earn);
        $points = LoyaltyPoints::heldBy($payment->booking_id) - $target;

        return $points > 0 ? ['customer_id' => (int) $last->customer_id, 'points' => $points, 'earn' => $earn] : null;
    }

    /**
     * The points a cancelled points payment gives back, exactly as it used them; null when none.
     *
     * @return array{customer_id: int, points: int}|null
     */
    public static function returnOf(BookingPayment $payment): ?array
    {
        if ($payment->method !== PaymentMethod::LoyaltyPoints || ! $payment->points_used) {
            return null;
        }

        $alreadyGiven = PointsEntry::query()->where('payment_id', $payment->id)
            ->where('kind', PointsKind::ReturnedBooking->value)->exists();
        if ($alreadyGiven) {
            return null;
        }

        $redeemed = PointsEntry::query()->where('payment_id', $payment->id)
            ->where('kind', PointsKind::Redeemed->value)->first();
        $customerId = $redeemed?->customer_id ?? $payment->booking?->customer_id;

        return $customerId ? ['customer_id' => (int) $customerId, 'points' => (int) $payment->points_used] : null;
    }

    /**
     * W-127 for the C-403 window, before the entry is cancelled: the points it takes back, the customer's name and
     * the balance after. Null when the cancellation takes no points back (AC-1: a pending payment never earned).
     */
    public static function warning(Transaction $tx): ?string
    {
        $payment = $tx->payment;
        if ($payment === null || $payment->booking_id === null) {
            return null;
        }

        // the qualifying fils once this entry is cancelled: a confirmed qualifying payment leaves the sum
        $after = LoyaltyPoints::qualifyingFils($payment->booking_id);
        if ($tx->status === TransactionStatus::Confirmed && LoyaltyPoints::earns($payment)) {
            $after -= (int) $payment->amount_fils;
        }

        $deduction = self::deduction($payment, $after);
        if ($deduction === null) {
            return null;
        }

        $customer = Customer::query()->find($deduction['customer_id']);

        return msg('W-127', [
            'ن' => $deduction['points'],
            'العميل' => $customer?->displayName() ?? '',
            'الرصيد' => LoyaltyPoints::signedNumber(LoyaltyPoints::signedBalanceOf($deduction['customer_id']) - $deduction['points']),
        ]);
    }

    /**
     * Writes the points lines of one cancelled payment, in the cancellation's transaction, with the customer row locked.
     * Returns the audit rows of those lines (none when there is nothing to take back or give).
     *
     * @return list<array{0: string, 1: ?string, 2: ?string}>
     */
    public static function cancelled(BookingPayment $payment, User $by): array
    {
        $rows = [];
        $qualifyingAfter = $payment->booking_id === null ? 0 : LoyaltyPoints::qualifyingFils($payment->booking_id);

        if ($deduction = self::deduction($payment, $qualifyingAfter)) {
            self::lock($deduction['customer_id']);
            PointsEntry::create([
                'customer_id' => $deduction['customer_id'],
                'kind' => PointsKind::Deducted,
                'points' => -$deduction['points'],
                'booking_id' => $payment->booking_id,
                'payment_id' => $payment->id,
                'transaction_id' => $payment->transaction_id,
                'earn_amount_fils' => $deduction['earn'],
                'note' => __('loyalty.deducted'),
                'created_by' => $by->id,
            ]);
            $rows[] = Audit::row('نقاط الولاء', null, LoyaltyPoints::signedNumber(-$deduction['points']));
        }

        if ($return = self::returnOf($payment)) {
            self::lock($return['customer_id']);
            PointsEntry::create([
                'customer_id' => $return['customer_id'],
                'kind' => PointsKind::ReturnedPayment,
                'points' => $return['points'],
                'booking_id' => $payment->booking_id,
                'payment_id' => $payment->id,
                'transaction_id' => $payment->transaction_id,
                'note' => __('loyalty.returned_payment'),
                'created_by' => $by->id,
            ]);
            $rows[] = Audit::row('نقاط الولاء', null, '+'.$return['points']);
        }

        return $rows;
    }

    private static function lock(int $customerId): void
    {
        Customer::query()->whereKey($customerId)->lockForUpdate()->first();
    }
}
