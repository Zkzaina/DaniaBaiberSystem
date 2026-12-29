<?php

namespace App\Support;

use App\Enums\PayableStatus;
use App\Enums\PayableType;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\TransactionDirection;
use App\Enums\TransactionStatus;
use App\Models\Branch;
use App\Models\CashClosing;
use App\Models\Payable;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * FIN-02 (US-066): paying a payable, cancelling a payment, cancelling a payable that was never paid.
 *
 * Every change locks the payable row first (FOR UPDATE), so two users cannot pay the same amount twice or pay past the
 * remaining (E-403), and it checks the branch-day closing row (CashClosing::lockDay, the same lock US-065 and US-068
 * use) so nothing is written on a closed day (E-401). A bulk payment checks every row before it writes any, so one
 * refusal leaves nothing paid.
 *
 * A refusal is returned as [code, vars]; null means it was saved.
 */
final class PayablePayments
{
    /** transactions.kind of a payment to a payable (plain text, FSD lists no values). */
    public const KIND = 'payable';

    /** The number prefix of an outgoing payment (the prototype's «OUT-»). */
    public const NUMBER_PREFIX = 'OUT';

    /**
     * One payment: the amount, the box (method, branch), the date and time, who paid, and the note.
     *
     * @param  array{payable: int, amount: int, version: ?int, method: string, branch: int, paid_at: CarbonImmutable, paid_by: int, note: ?string}  $row
     * @return array{0: string, 1: array<string, string>}|null
     */
    public static function record(array $row, User $by): ?array
    {
        return self::recordMany([$row], $by);
    }

    /**
     * Several payments in one database transaction: each row pays its payable up to the amount given, one outgoing
     * transaction per row. Every row is checked before any is written.
     *
     * @param  list<array{payable: int, amount: int, version: ?int, method: string, branch: int, paid_at: CarbonImmutable, paid_by: int, note: ?string}>  $rows
     * @return array{0: string, 1: array<string, string>}|null
     */
    public static function recordMany(array $rows, User $by): ?array
    {
        return DB::transaction(function () use ($rows, $by) {
            $now = CarbonImmutable::now(AmmanTime::ZONE);
            $checked = [];

            foreach ($rows as $row) {
                $payable = Payable::query()->lockForUpdate()->find($row['payable']);
                if (! $payable) {
                    return ['E-904', []];
                }
                if ($payable->status !== PayableStatus::Due) {
                    return ['E-905', []];
                }
                if ($row['version'] !== null && (int) $payable->version !== $row['version']) {
                    return ['E-905', []];
                }

                $method = PaymentMethod::tryFrom($row['method']);
                if (! $method || ! $method->movesBox() || $row['amount'] <= 0 || ! User::query()->whereKey($row['paid_by'])->whereIn('role', [Role::SA->value, Role::AD->value, Role::EM->value])->exists()) {
                    return ['E-001', []];
                }
                if ($row['paid_at']->greaterThan($now)) {
                    return ['E-116', []];
                }

                $remaining = (int) $payable->amount_fils - (int) $payable->paid_fils;
                if ($row['amount'] > $remaining) {
                    return ['E-403', ['المتبقي' => Money::number($remaining)]];
                }

                $branch = Branch::query()->find($row['branch']);
                if (! $branch) {
                    return ['E-001', []];
                }
                $boxDate = $row['paid_at']->setTimezone(AmmanTime::ZONE)->startOfDay();
                if (CashClosing::lockDay($branch->id, $boxDate)) {
                    return ['E-401', ['الفرع' => $branch->name]];
                }

                $checked[] = [$payable, $row, $method, $branch, $boxDate];
            }

            foreach ($checked as [$payable, $row, $method, $branch, $boxDate]) {
                $paid = (int) $payable->paid_fils + $row['amount'];
                $fully = $paid >= (int) $payable->amount_fils;

                Transaction::create([
                    'number' => TransactionNumbers::next($row['paid_at'], self::NUMBER_PREFIX),
                    'direction' => TransactionDirection::Out,
                    'kind' => self::KIND,
                    'method' => $method,
                    'amount_fils' => $row['amount'],
                    'branch_id' => $branch->id,
                    'tx_at' => $row['paid_at'],
                    'box_date' => $boxDate,
                    'booking_id' => $payable->booking_id,
                    'payable_id' => $payable->id,
                    'description' => $row['note'] ?: $payable->description,
                    'status' => TransactionStatus::Confirmed,
                    'created_by' => $by->id,
                    'confirmed_by' => $row['paid_by'],
                    'confirmed_at' => $row['paid_at'],
                ]);

                Payable::query()->whereKey($payable->id)->update([
                    'paid_fils' => $paid,
                    'status' => ($fully ? PayableStatus::Paid : PayableStatus::Due)->value,
                    'version' => DB::raw('version + 1'), 'updated_at' => $now,
                ]);

                Audit::log(Audit::PAYMENT, $payable, [
                    Audit::row('المدفوع', Money::number((int) $payable->paid_fils), Money::number($paid)),
                    Audit::row('الطريقة', null, $method->label()),
                    Audit::row('الصندوق', null, $branch->name),
                ], $by);
            }

            return null;
        });
    }

    /**
     * «إلغاء الدفع»: cancels the latest payment still standing and gives its amount back to the remaining. The
     * payment stays listed as «ملغاة». Refused on a closed day (E-401).
     *
     * @return array{0: string, 1: array<string, string>}|null
     */
    public static function cancelPayment(int $payableId, string $reason, User $by): ?array
    {
        $reason = trim($reason);
        if ($reason === '') {
            return ['E-001', []];
        }

        return DB::transaction(function () use ($payableId, $reason, $by) {
            $payable = Payable::query()->lockForUpdate()->find($payableId);
            if (! $payable) {
                return ['E-904', []];
            }

            $tx = Transaction::query()
                ->where('payable_id', $payable->id)
                ->where('direction', TransactionDirection::Out->value)
                ->where('status', '!=', TransactionStatus::Cancelled->value)
                ->orderByDesc('tx_at')->orderByDesc('id')
                ->lockForUpdate()->first();
            if (! $tx) {
                return ['E-905', []];
            }
            if (CashClosing::lockDay($tx->branch_id, $tx->box_date)) {
                return ['E-401', ['الفرع' => (string) $tx->branch?->name]];
            }

            $now = CarbonImmutable::now(AmmanTime::ZONE);
            $paid = (int) $payable->paid_fils - (int) $tx->amount_fils;

            Transaction::query()->whereKey($tx->id)->update([
                'status' => TransactionStatus::Cancelled->value, 'cancelled_by' => $by->id, 'cancelled_at' => $now,
                'cancel_reason' => mb_substr($reason, 0, 255), 'version' => DB::raw('version + 1'), 'updated_at' => $now,
            ]);
            // A paid-now standalone expense (US-067, UC-21) is cancelled as a whole: «إلغاء الحركة» makes it «ملغى».
            $direct = $payable->paid_directly || $payable->type === PayableType::SecurityRefund;
            Payable::query()->whereKey($payable->id)->update(array_merge([
                'paid_fils' => $paid, 'status' => ($direct ? PayableStatus::Cancelled : PayableStatus::Due)->value,
                'version' => DB::raw('version + 1'), 'updated_at' => $now,
            ], $direct ? [
                'cancelled_by' => $by->id, 'cancelled_at' => $now, 'cancel_reason' => mb_substr($reason, 0, 255),
            ] : []));
            if ($payable->type === PayableType::SecurityRefund) {
                SecurityDeposits::refundCancelled($payable);
            }

            Audit::log('cancel', $payable, [
                Audit::row('المدفوع', Money::number((int) $payable->paid_fils), Money::number($paid)),
                Audit::row('السبب', null, $reason),
            ], $by);

            return null;
        });
    }

    /**
     * «إلغاء المستحق»: cancels a due payable that has no payment. It stays listed as «ملغى»; the booking's profit
     * no longer counts it (BookingProfit ignores cancelled payables).
     *
     * @return array{0: string, 1: array<string, string>}|null
     */
    public static function cancelPayable(int $payableId, string $reason, User $by): ?array
    {
        $reason = trim($reason);
        if ($reason === '') {
            return ['E-001', []];
        }

        return DB::transaction(function () use ($payableId, $reason, $by) {
            $payable = Payable::query()->lockForUpdate()->find($payableId);
            if (! $payable) {
                return ['E-904', []];
            }
            // the purchase's payable is cancelled with its order (US-033), never on its own
            if ($payable->type === PayableType::Purchase || $payable->status !== PayableStatus::Due || (int) $payable->paid_fils > 0) {
                return ['E-905', []];
            }

            $now = CarbonImmutable::now(AmmanTime::ZONE);
            Payable::query()->whereKey($payable->id)->update([
                'status' => PayableStatus::Cancelled->value, 'cancel_reason' => mb_substr($reason, 0, 255),
                'cancelled_by' => $by->id, 'cancelled_at' => $now,
                'version' => DB::raw('version + 1'), 'updated_at' => $now,
            ]);
            if ($payable->type === PayableType::SecurityRefund) {
                SecurityDeposits::refundCancelled($payable);
            }

            Audit::log('cancel', $payable, [
                Audit::row('الحالة', __('statuses.payable.due'), __('statuses.payable.cancelled')),
                Audit::row('السبب', null, $reason),
            ], $by);

            return null;
        });
    }
}
