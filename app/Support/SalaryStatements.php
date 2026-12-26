<?php

namespace App\Support;

use App\Enums\CommissionKind;
use App\Enums\Role;
use App\Models\Commission;
use App\Models\PayrollSheet;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * COM-02 · كشف الراتب الشهري (US-082): the one place for a salary statement's figures and its rules.
 *
 * - BR-152: base + commissions + henna shares + adjustments = total. Adjustments are the automatic commission lines
 *   (A-90, US-081) and the manual ones of this screen.
 * - Review change: a statement is created at its first opening with the staff member's base salary; marking it «مصروف»
 *   saves its figures, and every edit of a paid statement is refused with E-780 on the server.
 * - A-66: marking «مصروف» writes no transactions row, so no box moves.
 * - Only SA and AD write (A-11 and the screen's rule); the screen refuses the others on every request.
 *
 * Every refusal is thrown as App\Support\Refusal, so the rows written before it are rolled back.
 */
final class SalaryStatements
{
    public const OPEN = 'open';

    /** The statement of a staff member for a month, created at its first opening (review change). */
    public static function open(User $staff, string $month): PayrollSheet
    {
        return DB::transaction(function () use ($staff, $month) {
            $sheet = PayrollSheet::query()->where('user_id', $staff->id)->where('month', $month)->lockForUpdate()->first();

            if ($sheet === null) {
                $sheet = PayrollSheet::create([
                    'user_id' => $staff->id,
                    'month' => $month,
                    'status' => self::OPEN,
                    'base_salary_fils' => (int) $staff->base_salary_fils,
                ]);
                Audit::log(Audit::CREATE, $sheet, [Audit::row('كشف الراتب', null, $month)]);
            }

            return $sheet;
        });
    }

    /**
     * The four figures of the statement. A paid statement shows the figures saved when it was marked, so a later
     * change to a commission line of that month does not move them.
     *
     * @return array{base: int, commission: int, henna: int, adjustments: int, total: int}
     */
    public static function figures(PayrollSheet $sheet): array
    {
        if ($sheet->status === Commissions::PAID && $sheet->total_fils !== null) {
            return [
                'base' => (int) $sheet->base_salary_fils,
                'commission' => (int) $sheet->commission_fils,
                'henna' => (int) $sheet->henna_fils,
                'adjustments' => (int) $sheet->adjustments_fils,
                'total' => (int) $sheet->total_fils,
            ];
        }

        $base = (int) $sheet->base_salary_fils;
        $commission = self::commissionSum($sheet, CommissionKind::Commission);
        $henna = self::commissionSum($sheet, CommissionKind::Henna);
        $adjustments = self::commissionSum($sheet, CommissionKind::Adjustment) + (int) $sheet->adjustments()->sum('amount_fils');

        return [
            'base' => $base,
            'commission' => $commission,
            'henna' => $henna,
            'adjustments' => $adjustments,
            'total' => $base + $commission + $henna + $adjustments,
        ];
    }

    /** The automatic adjustment lines of the month (A-90 and the cancellations), shown under «التسويات» tagged automatic. */
    public static function automaticLines(PayrollSheet $sheet)
    {
        return Commission::query()
            ->with('booking:id,number')
            ->where('user_id', $sheet->user_id)
            ->where('month', $sheet->month)
            ->where('kind', CommissionKind::Adjustment->value)
            ->orderBy('id')
            ->get();
    }

    /**
     * Saves the base salary of the month and the manual adjustments. The rows are checked by the screen (E-001, E-003,
     * E-009); a row with an id is one of this statement's, a row without one is new, and a removed row is soft-deleted.
     *
     * @param  list<array{id: ?int, label: string, amount: int}>  $rows
     */
    public static function save(int $sheetId, int $version, int $base, array $rows, User $actor): void
    {
        self::canWrite($actor);

        DB::transaction(function () use ($sheetId, $version, $base, $rows) {
            $sheet = self::lockOpen($sheetId, $version);
            $audit = [];

            if ($base !== (int) $sheet->base_salary_fils) {
                $audit[] = Audit::row('الراتب الأساسي للشهر', money((int) $sheet->base_salary_fils), money($base));
                $sheet->base_salary_fils = $base;
            }

            $kept = [];
            foreach ($rows as $row) {
                if ($row['id'] === null) {
                    $adjustment = $sheet->adjustments()->create(['label' => $row['label'], 'amount_fils' => $row['amount']]);
                    $audit[] = Audit::row('تسوية «'.$row['label'].'»', null, money($row['amount']));
                    $kept[] = $adjustment->id;

                    continue;
                }

                $adjustment = $sheet->adjustments()->whereKey($row['id'])->first();
                if ($adjustment === null) {
                    throw new Refusal(['E-905', []]);
                }
                if ($adjustment->label !== $row['label'] || (int) $adjustment->amount_fils !== $row['amount']) {
                    $audit[] = Audit::row('تسوية «'.$adjustment->label.'»', money((int) $adjustment->amount_fils), money($row['amount']));
                    $adjustment->fill(['label' => $row['label'], 'amount_fils' => $row['amount']])->save();
                }
                $kept[] = $adjustment->id;
            }

            foreach ($sheet->adjustments()->whereNotIn('id', $kept)->get() as $removed) {
                $audit[] = Audit::row('تسوية «'.$removed->label.'»', money((int) $removed->amount_fils), 'حذف');
                $removed->delete();
            }

            if ($audit !== []) {
                // The version goes up once with every saved change (FSD §7.4), so a form opened before this change
                // shows E-905 next time. touch() would not do it: it does not fire the Versioned update hook.
                $sheet->forceFill(['version' => (int) $sheet->version + 1])->save();
                Audit::log(Audit::UPDATE, $sheet, $audit);
            }
        });
    }

    /**
     * «تأشير مصروف» (C-780): the statement must be open and its month ended or the current one (E-781 for a later month),
     * and the payment date is not after today (E-005). Saves the figures as they are; writes no box movement (A-66).
     */
    public static function markPaid(int $sheetId, int $version, ?CarbonImmutable $paidOn, User $actor): void
    {
        self::canWrite($actor);

        DB::transaction(function () use ($sheetId, $version, $paidOn, $actor) {
            $sheet = self::lockOpen($sheetId, $version);

            if (Commissions::isFuture($sheet->month)) {
                throw new Refusal(['E-781', []]);
            }
            $today = CarbonImmutable::now(AmmanTime::ZONE)->startOfDay();
            if ($paidOn === null || $paidOn->startOfDay()->gt($today)) {
                throw new Refusal(['E-005', []]);
            }

            $figures = self::figures($sheet);
            $sheet->fill([
                'status' => Commissions::PAID,
                'paid_on' => $paidOn->startOfDay(),
                'paid_by' => $actor->id,
                'commission_fils' => $figures['commission'],
                'henna_fils' => $figures['henna'],
                'adjustments_fils' => $figures['adjustments'],
                'total_fils' => $figures['total'],
            ])->save();

            Audit::log(Audit::UPDATE, $sheet, [
                Audit::row('التأشير', 'مفتوح', 'مصروف'),
                Audit::row('تاريخ الصرف', null, AmmanTime::date($paidOn)),
                Audit::row('الإجمالي', null, money($figures['total'])),
            ]);
        });
    }

    /** «إلغاء التأشير» (C-781, SA and AD only): the statement is open again; the reason is written to the audit log. */
    public static function unmark(int $sheetId, int $version, string $reason, User $actor): void
    {
        abort_unless(in_array($actor->role, [Role::SA, Role::AD], true), 403);

        DB::transaction(function () use ($sheetId, $version, $reason) {
            $sheet = PayrollSheet::query()->whereKey($sheetId)->lockForUpdate()->first();
            if ($sheet === null) {
                throw new Refusal(['E-904', []]);
            }
            if ($sheet->status !== Commissions::PAID) {
                throw new Refusal(['E-905', []]);
            }
            if ((int) $sheet->version !== $version) {
                throw new Refusal(['E-905', []]);
            }

            $sheet->fill([
                'status' => self::OPEN,
                'paid_on' => null,
                'paid_by' => null,
                'commission_fils' => null,
                'henna_fils' => null,
                'adjustments_fils' => null,
                'total_fils' => null,
            ])->save();

            Audit::log(Audit::UPDATE, $sheet, [
                Audit::row('التأشير', 'مصروف', 'مفتوح'),
                Audit::row('سبب إلغاء التأشير', null, $reason),
            ]);
        });
    }

    /** SA and AD write; the others are refused on the server (403), whatever the screen shows. */
    private static function canWrite(User $actor): void
    {
        abort_unless(in_array($actor->role, [Role::SA, Role::AD], true), 403);
    }

    /**
     * Locks the statement for a write: E-904 when it is gone, E-780 when it is paid (a paid statement is never edited on
     * the server), E-905 when it changed since the screen opened.
     */
    private static function lockOpen(int $sheetId, int $version): PayrollSheet
    {
        $sheet = PayrollSheet::query()->whereKey($sheetId)->lockForUpdate()->first();
        if ($sheet === null) {
            throw new Refusal(['E-904', []]);
        }
        if ($sheet->status === Commissions::PAID) {
            throw new Refusal(['E-780', []]);
        }
        if ((int) $sheet->version !== $version) {
            throw new Refusal(['E-905', []]);
        }

        return $sheet;
    }

    private static function commissionSum(PayrollSheet $sheet, CommissionKind $kind): int
    {
        return (int) Commission::query()
            ->where('user_id', $sheet->user_id)
            ->where('month', $sheet->month)
            ->where('kind', $kind->value)
            ->sum('amount_fils');
    }
}
