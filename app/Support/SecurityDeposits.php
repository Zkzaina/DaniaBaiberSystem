<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\FineCollection;
use App\Enums\FineStatus;
use App\Enums\PayableStatus;
use App\Enums\PayableType;
use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use App\Enums\SecurityType;
use App\Enums\TransactionDirection;
use App\Enums\TransactionStatus;
use App\Models\Booking;
use App\Models\BookingFine;
use App\Models\BookingSecurity;
use App\Models\Branch;
use App\Models\CashClosing;
use App\Models\Payable;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * US-038 · the security deposit of a booking (BKG-11, BKG-03 fields 26–28, BKG-07 #37–#39; BR-081, A-53, A-54, A-56).
 *
 * The deposit is not part of the booking's price, remaining or profit: it has its own revenue entry (kind «تأمين»,
 * outside BookingBalance and BookingProfit). Every write runs inside a caller's DB transaction and throws a Refusal
 * (E-…) to roll back, so a refused step writes nothing.
 *
 * - record(): a live deposit per booking (A-56); the amount and type are set once, the type can be edited later (BKG-11
 *   «حفظ»), the amount cannot (A-53: cancel the entry in FIN-01 and record again).
 * - refund(): a refundable deposit net of the fines taken from it (A-54), paid as a payable «رد تأمين» on the chosen box.
 *   Allowed on completed and cancelled bookings too (FSD 6.1.1).
 * - A draft keeps its deposit unrecorded (team decision 4); «حفظ وتأكيد» records it.
 */
final class SecurityDeposits
{
    /** The live deposit of a booking: recorded or kept on a draft, not cancelled. */
    public static function current(Booking $b): ?BookingSecurity
    {
        return BookingSecurity::query()->where('booking_id', $b->id)->whereNull('cancelled_at')->first();
    }

    /** What may be refunded: a refundable deposit that is recorded and not refunded yet, less the fines taken from it. */
    public static function available(BookingSecurity $s): int
    {
        if ($s->transaction_id === null || $s->type !== SecurityType::Refundable || $s->cancelled_at !== null || $s->refunded_at !== null) {
            return 0;
        }

        return max(0, (int) $s->amount_fils - self::deducted($s));
    }

    /** The fines taken from this deposit (A-54): the active fines of the booking collected from the security (US-039). */
    public static function deducted(BookingSecurity $s): int
    {
        return (int) BookingFine::query()->where('booking_id', $s->booking_id)
            ->where('status', FineStatus::Active->value)
            ->where('collection', FineCollection::FromSecurity->value)->sum('amount_fils');
    }

    /** W-103 (BKG-14, BKG-15): a refundable deposit not returned yet. A warning only: it never blocks. */
    public static function warning(Booking $b): ?string
    {
        $s = self::current($b);
        $left = $s ? self::available($s) : 0;

        return $left > 0 ? msg('W-103', ['المبلغ' => Money::number($left)]) : null;
    }

    /**
     * A draft keeps its deposit unrecorded (team decision 4): the amount and type are saved, no revenue entry is made.
     * An empty amount ends the unrecorded row, which stays in the table (BR-006: no permanent delete).
     */
    public static function keepDraft(Booking $b, int $amount, ?SecurityType $type, ?string $note): void
    {
        $row = BookingSecurity::query()->where('booking_id', $b->id)->whereNull('cancelled_at')->whereNull('transaction_id')->first();
        if ($amount <= 0 || $type === null) {
            $row?->update(['cancelled_at' => CarbonImmutable::now()]);

            return;
        }
        if ($row) {
            $row->update(['amount_fils' => $amount, 'type' => $type, 'note' => $note]);

            return;
        }
        BookingSecurity::create(['booking_id' => $b->id, 'amount_fils' => $amount, 'type' => $type, 'note' => $note]);
    }

    /**
     * Records the deposit: its revenue entry («تأمين», waiting for confirmation in FIN-01) and the deposit row. A deposit kept
     * on a draft is recorded in its place. Refused (Refusal) on a booking that is not confirmed or postponed (E-118), on
     * a deposit already recorded (E-905), on a bad amount (E-003), a future time (E-116) and a closed box day (E-401).
     */
    public static function record(Booking $b, int $amount, SecurityType $type, PaymentMethod $method, int $branchId, CarbonImmutable $at, User $by, ?string $note, ?int $openedVersion = null): void
    {
        $fresh = Booking::query()->lockForUpdate()->find($b->id);
        if ($fresh === null) {
            throw new Refusal(['E-904', []]);
        }
        if ($openedVersion !== null && (int) $fresh->version !== $openedVersion) {
            throw new Refusal(['E-905', []]);
        }
        if (! in_array($fresh->status, [BookingStatus::Confirmed, BookingStatus::Postponed], true)) {
            throw new Refusal(['E-118', []]);
        }
        $row = self::current($fresh);
        if ($row !== null && $row->transaction_id !== null) {
            throw new Refusal(['E-905', []]);
        }
        if ($amount <= 0) {
            throw new Refusal(['E-003', []]);
        }
        $day = self::day($at, $branchId, $method);

        $tx = Transaction::create([
            'number' => TransactionNumbers::next($at),
            'direction' => TransactionDirection::In,
            'kind' => PaymentKind::Security->value,
            'method' => $method,
            'amount_fils' => $amount,
            'branch_id' => $branchId,
            'tx_at' => $at,
            'box_date' => $day->toDateString(),
            'booking_id' => $fresh->id,
            'description' => $note,
            'status' => TransactionStatus::Pending,
            'created_by' => $by->id,
        ]);

        $values = ['amount_fils' => $amount, 'type' => $type, 'note' => $note, 'transaction_id' => $tx->id, 'recorded_by' => $by->id, 'recorded_at' => CarbonImmutable::now()];
        if ($row) {
            $row->update($values);
        } else {
            BookingSecurity::create([...$values, 'booking_id' => $fresh->id]);
        }

        Audit::log('security_record', $fresh, [Audit::row('التأمين', null, money($amount).' · '.$type->label())], $by);
    }

    /** BKG-11 «حفظ»: the type and the note of a recorded deposit. The amount does not change (A-53). */
    public static function edit(Booking $b, SecurityType $type, ?string $note, User $by): void
    {
        $fresh = Booking::query()->lockForUpdate()->find($b->id);
        $row = $fresh ? self::current($fresh) : null;
        if ($row === null || $row->transaction_id === null) {
            throw new Refusal(['E-904', []]);
        }
        if (in_array($fresh->status, [BookingStatus::Draft, BookingStatus::Completed, BookingStatus::Cancelled], true)) {
            throw new Refusal(['E-118', []]);
        }
        if ($row->refunded_at !== null) {
            throw new Refusal(['E-905', []]);
        }

        $rows = [];
        if ($row->type !== $type) {
            $rows[] = Audit::row('النوع', $row->type->label(), $type->label());
        }
        if (($row->note ?? '') !== ($note ?? '')) {
            $rows[] = Audit::row('الملاحظة', $row->note, $note);
        }
        $row->update(['type' => $type, 'note' => $note]);
        if ($rows !== []) {
            Audit::log('security_edit', $fresh, $rows, $by);
        }
    }

    /**
     * BKG-11 «رد التأمين» (after C-110): the available amount goes out as a payable «رد تأمين», paid at once on the chosen
     * box through PayablePayments (so FIN-02 shows it as paid). Allowed on completed and cancelled bookings (FSD 6.1.1).
     */
    public static function refund(Booking $b, PaymentMethod $method, int $branchId, CarbonImmutable $at, User $by, ?string $note, ?int $openedVersion = null): void
    {
        $fresh = Booking::query()->lockForUpdate()->find($b->id);
        $row = $fresh ? self::current($fresh) : null;
        if ($row === null || $row->transaction_id === null) {
            throw new Refusal(['E-904', []]);
        }
        if ($openedVersion !== null && (int) $fresh->version !== $openedVersion) {
            throw new Refusal(['E-905', []]);
        }
        $amount = self::available($row);
        if ($amount <= 0) {
            throw new Refusal(['E-905', []]);
        }
        $day = self::day($at, $branchId, $method);

        $payable = Payable::create([
            'type' => PayableType::SecurityRefund,
            'booking_id' => $fresh->id,
            'description' => 'رد تأمين'.($note ? ' — '.$note : ''),
            'paid_directly' => true,   // UC-21: «إلغاء الحركة» cancels it as a whole, and the deposit is held again
            'amount_fils' => $amount,
            'paid_fils' => 0,
            'due_date' => $day->toDateString(),
            'status' => PayableStatus::Due,
        ]);
        $refusal = PayablePayments::recordMany([[
            'payable' => $payable->id, 'amount' => $amount, 'version' => null, 'method' => $method->value,
            'branch' => $branchId, 'paid_at' => $at, 'paid_by' => $by->id, 'note' => $note,
        ]], $by);
        if ($refusal !== null) {
            throw new Refusal($refusal);
        }

        $row->update(['refunded_at' => CarbonImmutable::now(), 'refunded_fils' => $amount, 'refund_payable_id' => $payable->id]);
        Audit::log('security_refund', $fresh, [Audit::row('التأمين', 'محتفظ به', 'مُسترد '.money($amount))], $by);
    }

    /**
     * RevenueEntries::cancelled: a cancelled «تأمين» entry frees the deposit (A-53), so the deposit can be recorded again.
     */
    public static function entryCancelled(Transaction $tx): void
    {
        BookingSecurity::query()->where('transaction_id', $tx->id)->whereNull('cancelled_at')
            ->update(['cancelled_at' => CarbonImmutable::now()]);
    }

    /**
     * Whether the entry of a deposit can still be cancelled in FIN-01: not once it was refunded or a fine was taken from it
     * (more would have left than came in). The refund or the fine is cancelled first.
     */
    public static function entryCancellable(Transaction $tx): bool
    {
        $row = BookingSecurity::query()->where('transaction_id', $tx->id)->whereNull('cancelled_at')->first();

        return $row === null || ($row->refunded_at === null && self::deducted($row) === 0);
    }

    /** PayablePayments: the refund was cancelled in FIN-02, so the deposit is held again and can be refunded. */
    public static function refundCancelled(Payable $payable): void
    {
        BookingSecurity::query()->where('refund_payable_id', $payable->id)
            ->update(['refunded_at' => null, 'refunded_fils' => 0, 'refund_payable_id' => null]);
    }

    /**
     * The entry of a fine taken from the deposit is cancelled in FIN-01: its amount returns to the deposit (team decision
     * 5), and the fine is owed again («تُقبض لاحقاً»), so it can be collected another way or cancelled with its reason.
     *
     * @return list<array{0: string, 1: ?string, 2: ?string}>
     */
    public static function fineEntryCancelled(Transaction $tx): array
    {
        $fine = $tx->payment ? BookingFine::query()->where('payment_id', $tx->payment->id)
            ->where('status', FineStatus::Active->value)->where('collection', FineCollection::FromSecurity->value)->first() : null;
        if ($fine === null) {
            return [];
        }
        $fine->update(['collection' => FineCollection::Later]);

        return [Audit::row('طريقة التحصيل', FineCollection::FromSecurity->label(), FineCollection::Later->label())];
    }

    /**
     * The box day of a money step: a box method on an open day in Amman time (E-116 for a future time, E-401 for a closed
     * box day). Throws the refusal; returns the day.
     */
    private static function day(CarbonImmutable $at, int $branchId, PaymentMethod $method): CarbonImmutable
    {
        if (! $method->movesBox()) {
            throw new Refusal(['E-001', []]);
        }
        if ($at->greaterThan(CarbonImmutable::now())) {
            throw new Refusal(['E-116', []]);
        }
        $branch = Branch::query()->find($branchId);
        if ($branch === null) {
            throw new Refusal(['E-001', []]);
        }
        $day = $at->setTimezone(AmmanTime::ZONE)->startOfDay();
        if (CashClosing::lockDay($branch->id, $day)) {
            throw new Refusal(['E-401', ['الفرع' => $branch->name]]);
        }

        return $day;
    }
}
