<?php

namespace App\Support;

use App\Enums\PaymentMethod;
use App\Enums\TransactionDirection;
use App\Enums\TransactionStatus;
use App\Models\Branch;
use App\Models\CashClosing;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * FIN-04 «الصندوق اليومي والتسكير» (US-068; BR-093, BR-094, BR-096, A-10, A-17).
 *
 * The summary of a branch box on a day, per method (cash, CliQ, bank): what is confirmed in, what is still pending,
 * what is paid out, and the net. «رصيد العميل», «نقاط الولاء» and «من التأمين» are outside the boxes and stay out.
 *
 * Closing and reopening write one cash_closings row each, in one transaction that locks the row (the same lock
 * RevenueEntries and PayablePayments take, CashClosing::lockDay), so nothing can be confirmed, cancelled or paid on
 * a day while it is being closed. E-402 counts every pending revenue entry of the branch and day, credit and points
 * included (team review); the summary leaves those two out, so the number can be larger than the pending column.
 */
final class CashBox
{
    /** The box methods of the summary: cash, CliQ and bank (BR-094). */
    public static function methods(): array
    {
        return array_values(array_filter(PaymentMethod::cases(), fn (PaymentMethod $m) => $m->movesBox()));
    }

    /**
     * @return array{rows: array<string, array{in: int, pending: int, out: int, net: int}>, total: array{in: int, pending: int, out: int, net: int}}
     */
    public static function summary(int $branchId, CarbonImmutable $day): array
    {
        $rows = [];
        foreach (self::methods() as $m) {
            $rows[$m->value] = ['in' => 0, 'pending' => 0, 'out' => 0, 'net' => 0];
        }

        $sums = Transaction::query()->movesBox()
            ->where('branch_id', $branchId)->whereDate('box_date', $day->toDateString())
            ->selectRaw('method, direction, status, SUM(amount_fils) AS s')
            ->groupBy('method', 'direction', 'status')
            ->toBase()->get();

        foreach ($sums as $s) {
            $method = (string) $s->method;
            if (! isset($rows[$method])) {
                continue;
            }
            $amount = (int) $s->s;
            $in = (string) $s->direction === TransactionDirection::In->value;
            $status = (string) $s->status;

            if ($in && $status === TransactionStatus::Confirmed->value) {
                $rows[$method]['in'] += $amount;
            } elseif ($in && $status === TransactionStatus::Pending->value) {
                $rows[$method]['pending'] += $amount;
            } elseif (! $in && $status === TransactionStatus::Confirmed->value) {
                $rows[$method]['out'] += $amount;
            }
        }

        $total = ['in' => 0, 'pending' => 0, 'out' => 0, 'net' => 0];
        foreach ($rows as $k => $r) {
            $rows[$k]['net'] = $r['in'] - $r['out'];
            foreach (['in', 'pending', 'out', 'net'] as $f) {
                $total[$f] += $rows[$k][$f];
            }
        }

        return ['rows' => $rows, 'total' => $total];
    }

    /** E-402: every pending revenue entry of the branch and day, whatever its method. */
    public static function pendingCount(int $branchId, CarbonImmutable $day): int
    {
        return Transaction::query()
            ->where('branch_id', $branchId)->whereDate('box_date', $day->toDateString())
            ->where('direction', TransactionDirection::In->value)
            ->where('status', TransactionStatus::Pending->value)
            ->count();
    }

    /** The box movements of the day, in time order (FIN-04 «قائمة حركات اليوم»). */
    public static function movements(int $branchId, CarbonImmutable $day): Collection
    {
        return Transaction::query()->movesBox()
            ->where('branch_id', $branchId)->whereDate('box_date', $day->toDateString())
            ->with(['booking:id,number', 'payable:id,description'])
            ->orderBy('tx_at')->orderBy('id')
            ->get();
    }

    /** The closing row of a day, or null when the day was never closed. */
    public static function row(int $branchId, CarbonImmutable $day): ?CashClosing
    {
        return CashClosing::query()->where('branch_id', $branchId)
            ->whereDate('closing_date', $day->toDateString())->first();
    }

    /** «تسكير اليوم» (C-401): refused on a future day (E-405), on pending entries (E-402) and on a day already closed (E-905). */
    public static function close(int $branchId, CarbonImmutable $day, User $by): ?array
    {
        $today = CarbonImmutable::now(AmmanTime::ZONE)->startOfDay();
        if ($day->startOfDay()->greaterThan($today)) {
            return ['E-405', []];
        }

        try {
            DB::transaction(function () use ($branchId, $day, $by) {
                $now = CarbonImmutable::now(AmmanTime::ZONE);
                $fresh = DB::table('cash_closings')->insertOrIgnore([
                    'branch_id' => $branchId, 'closing_date' => $day->toDateString(), 'totals' => null,
                    'closed_by' => $by->id, 'closed_at' => $now, 'version' => 1,
                    'created_at' => $now, 'updated_at' => $now,
                ]) === 1;

                $row = CashClosing::query()->where('branch_id', $branchId)
                    ->whereDate('closing_date', $day->toDateString())->lockForUpdate()->firstOrFail();

                if (! $fresh && $row->isClosedDay()) {
                    throw new Refusal(['E-905', []]);
                }

                $pending = self::pendingCount($branchId, $day);
                if ($pending > 0) {
                    throw new Refusal(['E-402', ['العدد' => (string) $pending]]);
                }

                $summary = self::summary($branchId, $day);
                $updates = ['totals' => $summary, 'version' => DB::raw('version + 1'), 'updated_at' => $now];
                if (! $fresh) {
                    $updates += ['reclosed_by' => $by->id, 'reclosed_at' => $now];
                }
                CashClosing::query()->whereKey($row->id)->update($updates);

                Audit::log('close', $row, [
                    Audit::row('الحالة', 'مفتوح', 'مسكّر'),
                    Audit::row('المقبوض المؤكد', null, Money::number($summary['total']['in'])),
                    Audit::row('المدفوع', null, Money::number($summary['total']['out'])),
                    Audit::row('الصافي', null, Money::number($summary['total']['net'])),
                ], $by);
            });

            return null;
        } catch (Refusal $e) {
            return $e->refusal;
        }
    }

    /**
     * «إعادة فتح اليوم» (C-402, A-10): reopens a closed day with its reason, which is kept on the row and in the
     * audit log. Refused without a reason (E-001) and on a day that is not closed (E-905).
     */
    public static function reopen(int $branchId, CarbonImmutable $day, string $reason, User $by): ?array
    {
        $reason = trim($reason);
        if ($reason === '') {
            return ['E-001', []];
        }

        try {
            DB::transaction(function () use ($branchId, $day, $reason, $by) {
                $now = CarbonImmutable::now(AmmanTime::ZONE);
                $row = CashClosing::query()->where('branch_id', $branchId)
                    ->whereDate('closing_date', $day->toDateString())->lockForUpdate()->first();

                if (! $row || ! $row->isClosedDay()) {
                    throw new Refusal(['E-905', []]);
                }

                CashClosing::query()->whereKey($row->id)->update([
                    'reopened_by' => $by->id, 'reopened_at' => $now, 'reopen_reason' => mb_substr($reason, 0, 255),
                    'version' => DB::raw('version + 1'), 'updated_at' => $now,
                ]);

                Audit::log('reopen', $row, [
                    Audit::row('الحالة', 'مسكّر', 'مفتوح'),
                    Audit::row('السبب', null, $reason),
                ], $by);
            });

            return null;
        } catch (Refusal $e) {
            return $e->refusal;
        }
    }

    /** The name of the branch, for the messages. */
    public static function branchName(int $branchId): string
    {
        return (string) Branch::query()->whereKey($branchId)->value('name');
    }
}
