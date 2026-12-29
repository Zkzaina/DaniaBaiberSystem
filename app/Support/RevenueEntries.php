<?php

namespace App\Support;

use App\Enums\CreditDirection;
use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Models\Booking;
use App\Models\CashClosing;
use App\Models\CreditEntry;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * FIN-01 «تأكيد» and «إلغاء» of a revenue entry (US-065; BR-090, BR-095, BR-096). Each runs in one database
 * transaction that locks the entry and its branch-day closing row (CashClosing::lockDay, the lock US-068 takes to
 * close), so an entry is never confirmed or cancelled while its day is being closed. The day is the entry's own
 * box_date for its branch box, not today. Points (US-083, US-086-a) are added in confirmed() and cancelled().
 */
final class RevenueEntries
{
    /** The «رصيد العميل» ledger line when such a payment is cancelled (US-065 review). */
    public const CREDIT_BACK_NOTE = 'إعادة بعد إلغاء دفعة';

    /**
     * #5 «تأكيد»: a pending entry becomes «مؤكد» with who confirmed it and when. Returns the refusal as
     * [code, vars] (E-904, E-905 when it is no longer pending, E-401 on a closed day), or null.
     *
     * @return array{0: string, 1: array<string, string>}|null
     */
    public static function confirm(int $id, User $by): ?array
    {
        return DB::transaction(function () use ($id, $by) {
            $tx = self::locked($id);
            if (! $tx) {
                return ['E-904', []];
            }
            if ($tx->status !== TransactionStatus::Pending) {
                return ['E-905', []];
            }
            if ($closed = self::closedDay($tx)) {
                return $closed;
            }

            $now = CarbonImmutable::now();
            Transaction::query()->whereKey($tx->id)->update([
                'status' => TransactionStatus::Confirmed->value, 'confirmed_by' => $by->id, 'confirmed_at' => $now,
                'version' => DB::raw('version + 1'), 'updated_at' => $now,
            ]);
            // loyalty points of the confirmation (US-083) are written before the audit line, so it names them
            $points = self::confirmed($tx->fresh(), $by);
            Audit::log('confirm', $tx, [Audit::row('الحالة', self::label(TransactionStatus::Pending), self::label(TransactionStatus::Confirmed)), ...$points]);

            return null;
        });
    }

    /**
     * #7 «تأكيد المحدد» (after C-404): confirms every pending entry given, skipping those whose day is closed.
     *
     * @param  list<int>  $ids
     * @return array{confirmed: int, skipped: int, branch: ?string} the branch of the first skipped entry, for E-401
     */
    public static function confirmMany(array $ids, User $by): array
    {
        $done = 0;
        $skipped = 0;
        $branch = null;
        foreach (array_unique(array_map('intval', $ids)) as $id) {
            $refused = self::confirm($id, $by);
            if ($refused === null) {
                $done++;
            } elseif ($refused[0] === 'E-401') {
                $skipped++;
                $branch ??= $refused[1]['الفرع'];
            }
        }

        return ['confirmed' => $done, 'skipped' => $skipped, 'branch' => $branch];
    }

    /**
     * #6 «إلغاء» (after C-403 with its reason): the entry stays listed as «ملغى» with who cancelled it, when and
     * why; then its effects (cancelled()). Returns the refusal as [code, vars] (E-001, E-904, E-905, E-401), or null.
     *
     * @return array{0: string, 1: array<string, string>}|null
     */
    public static function cancel(int $id, string $reason, User $by): ?array
    {
        $reason = trim($reason);
        if ($reason === '') {
            return ['E-001', []];
        }

        return DB::transaction(function () use ($id, $reason, $by) {
            $tx = self::locked($id);
            if (! $tx) {
                return ['E-904', []];
            }
            if ($tx->status === TransactionStatus::Cancelled) {
                return ['E-905', []];
            }
            if ($closed = self::closedDay($tx)) {
                return $closed;
            }

            if (! SecurityDeposits::entryCancellable($tx)) {
                return ['E-905', []];   // refunded, or a fine was taken from it: no FSD code for either (as in US-038)
            }
            if ($tx->method === PaymentMethod::FromSecurity && $tx->booking && SecurityDeposits::current($tx->booking)?->refunded_at) {
                return ['E-905', []];   // the rest of the deposit already went back: the refund is cancelled first
            }

            $from = $tx->status;
            $now = CarbonImmutable::now();
            Transaction::query()->whereKey($tx->id)->update([
                'status' => TransactionStatus::Cancelled->value, 'cancelled_by' => $by->id, 'cancelled_at' => $now,
                'cancel_reason' => mb_substr($reason, 0, 255), 'version' => DB::raw('version + 1'), 'updated_at' => $now,
            ]);
            $points = self::cancelled($tx->fresh(), $by);
            Audit::log('cancel', $tx, [
                Audit::row('الحالة', self::label($from), self::label(TransactionStatus::Cancelled)),
                Audit::row('السبب', null, $reason),
                ...$points,
            ]);

            return null;
        });
    }

    /** The entry, locked after its booking: a payment and a cancellation of the booking take the same locks in this order. */
    private static function locked(int $id): ?Transaction
    {
        if ($booking = Transaction::query()->whereKey($id)->value('booking_id')) {
            Booking::query()->whereKey($booking)->lockForUpdate()->first();
        }

        return Transaction::query()->lockForUpdate()->find($id);
    }

    /** E-401 when the entry's box day is closed; the closing row is locked until the end of the transaction. */
    private static function closedDay(Transaction $tx): ?array
    {
        if (! $tx->method->movesBox()) {
            return null;   // «رصيد العميل» and «رصيد افتتاحي» are outside the boxes (BR-094)
        }

        return CashClosing::lockDay($tx->branch_id, $tx->box_date)
            ? ['E-401', ['الفرع' => (string) $tx->branch?->name]]
            : null;
    }

    /** What a confirmation does besides the entry: the loyalty points of an eligible payment (US-083). Returns their audit rows. */
    private static function confirmed(Transaction $tx, User $by): array
    {
        return LoyaltyPoints::confirmed($tx, $by);
    }

    /**
     * What a cancellation does besides the entry (US-065 review): the booking's remaining grows, and a «رصيد العميل»
     * payment gives its amount back to the customer's credit. The points of the payment (US-086-a, W-127) are taken
     * back or given back here; their audit rows are returned for the cancel line. Later stories add their part here:
     * security entries (US-038, already in), fines «من التأمين» (US-039).
     *
     * @return list<array{0: string, 1: ?string, 2: ?string}>
     */
    private static function cancelled(Transaction $tx, User $by): array
    {
        SecurityDeposits::entryCancelled($tx);   // US-038: a cancelled deposit entry frees the deposit (A-53)
        $payment = $tx->payment;
        $rows = [...SecurityDeposits::fineEntryCancelled($tx),
        ];
        $returned = 0;
        if ($payment) {   // before refresh(), which reads what moved
            $before = BookingBalance::moved((int) $payment->booking_id);
            $rows = [...$rows, ...BookingDifference::paymentCancelled($payment, $by)];
            // the booking was cancelled first: its money is already in the credit
            [$returned, $taken] = BookingCancellation::paymentCancelled($payment, $before - BookingBalance::moved((int) $payment->booking_id), $by);
            $rows = [...$rows, ...$taken];
        }
        if ($tx->booking) {
            BookingBalance::refresh($tx->booking);
        }
        // to whoever's credit was used, also when the booking's customer was changed since
        $owner = $payment?->method === PaymentMethod::CustomerCredit
            ? (CreditEntry::query()->where('payment_id', $payment->id)->where('direction', CreditDirection::Out->value)->value('customer_id') ?? $tx->booking?->customer_id)
            : null;
        $back = $owner ? (int) $payment->amount_fils - $returned : 0;
        if ($back > 0) {
            CreditEntry::create([
                'customer_id' => $owner, 'booking_id' => $tx->booking_id,
                'direction' => CreditDirection::In, 'amount_fils' => $back,
                'payment_id' => $payment->id, 'note' => self::CREDIT_BACK_NOTE, 'created_by' => $by->id,
            ]);
        }

        return $payment ? [...$rows, ...LoyaltyReversals::cancelled($payment, $by)] : $rows;   // US-086-a: points taken back or given back
    }

    public static function label(TransactionStatus $s): string
    {
        return trans('statuses.revenue.'.$s->value, [], 'ar');
    }

    /** «النوع» as FIN-01 shows it: the payment kind's label, or the stored text (standalone revenue, US-067). */
    public static function kindLabel(?string $kind): string
    {
        if ($kind === StandaloneEntries::KIND) {
            return StandaloneEntries::KIND_LABEL;
        }

        return PaymentKind::tryFrom((string) $kind)?->label() ?? ((string) $kind ?: Audit::NONE);
    }
}
