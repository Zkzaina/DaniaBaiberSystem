<?php

namespace App\Support;

use App\Enums\PayableStatus;
use App\Enums\PayableType;
use App\Enums\TransactionDirection;
use App\Enums\TransactionStatus;
use App\Models\Payable;
use App\Models\Supplier;
use App\Models\Transaction;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * SUP-03 «الكشف» (US-032): the ledger of one supplier and its three figures (BR-160).
 *
 * The lines are his dues (external stock from a booking, purchase from an order) and the outgoing payments made on them,
 * in date order, each with the balance after it. Cancelled dues and cancelled payments are left out (A-29). A period
 * filter only hides lines: the balance after each line always counts every line before it.
 */
final class SupplierStatement
{
    /** The rule of CMP-11: more rows than this cannot be exported. */
    public const MAX_EXPORT_ROWS = 10_000;

    /** The payable types a supplier is owed by (Supplier::BALANCE_TYPES, as the balance reads them). */
    public static function types(): array
    {
        return array_map(fn (PayableType $t) => $t->value, Supplier::BALANCE_TYPES);
    }

    /**
     * Every line of the statement, oldest first: a due (kind «due») or a payment (kind «payment»), each with its
     * balance after it. A due carries its booking or purchase number as text.
     *
     * @return list<array{day: string, kind: string, text: string, due: ?int, paid: ?int, balance: int, payable: ?Payable, method: ?string}>
     */
    public static function lines(Supplier $supplier): array
    {
        $payables = Payable::query()
            ->where('supplier_id', $supplier->id)
            ->whereIn('type', self::types())
            ->where('status', '!=', PayableStatus::Cancelled->value)
            ->with(['booking:id,number', 'purchase:id,number'])
            ->get();

        $payments = Transaction::query()
            ->whereIn('payable_id', $payables->pluck('id'))
            ->where('direction', TransactionDirection::Out->value)
            ->where('status', '!=', TransactionStatus::Cancelled->value)
            ->get();

        $rows = [];
        foreach ($payables as $p) {
            $rows[] = [
                'day' => ($p->due_date ?? $p->created_at)->toDateString(), 'order' => 0, 'id' => $p->id,
                'kind' => 'due', 'text' => self::dueText($p), 'due' => (int) $p->amount_fils, 'paid' => null,
                'payable' => $p, 'method' => null,
            ];
        }
        foreach ($payments as $t) {
            $rows[] = [
                'day' => $t->box_date->toDateString(), 'order' => 1, 'id' => $t->id,
                'kind' => 'payment', 'text' => 'دفعة', 'due' => null, 'paid' => (int) $t->amount_fils,
                'payable' => $payables->firstWhere('id', $t->payable_id), 'method' => $t->method?->label(),
            ];
        }

        usort($rows, fn ($a, $b) => [$a['day'], $a['order'], $a['id']] <=> [$b['day'], $b['order'], $b['id']]);

        $balance = 0;
        foreach ($rows as &$row) {
            $balance += ($row['due'] ?? 0) - ($row['paid'] ?? 0);
            $row['balance'] = $balance;
        }

        return $rows;
    }

    /** The text of a due: «مخزون خارجي — حجز {الرقم}» or «مشتريات {الرقم}» (the prototype's wording). */
    public static function dueText(Payable $p): string
    {
        return match ($p->type) {
            PayableType::Purchase => 'مشتريات '.($p->purchase?->number ?? ''),
            default => 'مخزون خارجي'.($p->booking ? ' — حجز '.$p->booking->number : ''),
        };
    }

    /**
     * The lines whose day is in the period (either end may be open). Dates are Amman days.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    public static function inPeriod(array $rows, ?CarbonImmutable $from, ?CarbonImmutable $to): array
    {
        $start = $from?->toDateString();
        $end = $to?->toDateString();

        return array_values(array_filter($rows, fn (array $r) => ($start === null || $r['day'] >= $start)
            && ($end === null || $r['day'] <= $end)));
    }

    /**
     * The three figures of the header (BR-160): what is owed, what is paid of it, and what is left. Cancelled dues are
     * not counted.
     *
     * @return array{due: int, paid: int, remaining: int}
     */
    public static function figures(Supplier $supplier): array
    {
        $row = Payable::query()
            ->where('supplier_id', $supplier->id)
            ->whereIn('type', self::types())
            ->where('status', '!=', PayableStatus::Cancelled->value)
            ->selectRaw('COALESCE(SUM(amount_fils), 0) AS due, COALESCE(SUM(paid_fils), 0) AS paid')
            ->toBase()->first();

        $due = (int) $row->due;
        $paid = (int) $row->paid;

        return ['due' => $due, 'paid' => $paid, 'remaining' => $due - $paid];
    }

    /** The rows of one Excel sheet, in the statement's columns: day, text, due, paid, balance (fils). */
    public static function exportRows(Collection|array $rows): array
    {
        return collect($rows)->map(fn (array $r) => [
            AmmanTime::date(CarbonImmutable::parse($r['day'], AmmanTime::ZONE)),
            $r['text'],
            $r['due'],
            $r['paid'],
            $r['balance'],
        ])->values()->all();
    }
}
