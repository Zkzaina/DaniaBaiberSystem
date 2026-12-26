<?php

namespace App\Support;

use App\Enums\PayableStatus;
use App\Models\Payable;
use App\Models\Supplier;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * SUP-03 «تسجيل دفعة للمورد» (US-032, A-79): one amount paid to a supplier, spread over his open dues, oldest first
 * (earliest due date, then creation).
 *
 * The supplier's open dues are locked (FOR UPDATE) in one transaction before anything is spread, so two users paying at
 * once cannot pay more than what is left (E-403). The spreading is then written by PayablePayments::recordMany: one
 * outgoing transaction per due settled, all with the same box, method, day and payer, and the same checks (E-116, E-401).
 * A refusal writes nothing.
 *
 * A refusal is returned as [code, vars]; null means it was saved.
 */
final class SupplierPayments
{
    /**
     * @return array{0: string, 1: array<string, string>}|null
     */
    public static function pay(Supplier $supplier, int $amount, string $method, int $branchId, CarbonImmutable $paidAt, int $paidBy, ?string $note, User $by): ?array
    {
        return DB::transaction(function () use ($supplier, $amount, $method, $branchId, $paidAt, $paidBy, $note, $by) {
            $dues = Payable::query()
                ->where('supplier_id', $supplier->id)
                ->whereIn('type', SupplierStatement::types())
                ->where('status', PayableStatus::Due->value)
                ->orderBy('due_date')->orderBy('id')
                ->lockForUpdate()->get();

            $left = $dues->sum(fn (Payable $p) => (int) $p->amount_fils - (int) $p->paid_fils);
            if ($amount > $left) {
                return ['E-403', ['المتبقي' => Money::number($left)]];
            }

            $rows = [];
            $rest = $amount;
            foreach ($dues as $due) {
                $owed = (int) $due->amount_fils - (int) $due->paid_fils;
                if ($rest <= 0 || $owed <= 0) {
                    continue;
                }
                $take = min($owed, $rest);
                $rows[] = [
                    'payable' => $due->id, 'amount' => $take, 'version' => null, 'method' => $method,
                    'branch' => $branchId, 'paid_at' => $paidAt, 'paid_by' => $paidBy, 'note' => $note,
                ];
                $rest -= $take;
            }

            if ($rows === []) {
                return ['E-905', []];
            }

            return PayablePayments::recordMany($rows, $by);
        });
    }
}
