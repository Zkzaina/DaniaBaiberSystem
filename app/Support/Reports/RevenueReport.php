<?php

namespace App\Support\Reports;

use App\Enums\PayableStatus;
use App\Enums\PaymentMethod;
use App\Enums\TransactionDirection;
use App\Enums\TransactionStatus;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Payable;
use App\Models\Transaction;
use App\Support\AmmanTime;
use App\Support\BookingAgenda;
use App\Support\BookingProfit;
use App\Support\Money;
use App\Support\StandaloneEntries;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * RPT-04 · تقرير الإيرادات والمدفوعات (US-079): every number of the report, in one place.
 *
 * The cards follow FSD §9: KPI-05 received (confirmed, in the boxes only), KPI-06 pending (the same), KPI-07 paid
 * (confirmed out-payments), KPI-08 net (KPI-05 − KPI-07), KPI-09 booking profit (BookingProfit, BR-084) and KPI-10 open
 * payables at the end of the period. Money outside the boxes (customer credit, loyalty points, from the security,
 * opening balances) is left out of the cards and of section 2, and shown in section 4 (BR-142, team review).
 * Loyalty points are left out of section 4 and of the profit columns for now: US-086-b adds them (team review).
 * The security deposit and the opening balances are never profit (BR-084).
 *
 * Common rules (team review, FSD 6.13): drafts, cancelled bookings and postponed bookings without a date never count
 * (BookingAgenda::counted, A-24); the figures count confirmed entries only unless the filter includes «بانتظار التأكيد».
 */
final class RevenueReport
{
    /** The methods of section 4, boxes first; the last three stay out of the boxes (BR-093). */
    public static function methods(): array
    {
        return [
            PaymentMethod::Cash, PaymentMethod::Cliq, PaymentMethod::Bank,
            PaymentMethod::FromSecurity, PaymentMethod::CustomerCredit, PaymentMethod::LoyaltyPoints,
        ];
    }

    /** Section 2 groups, by the kind of the revenue entry: a top-up («تكملة») counts under «دفعة» (team review). */
    public const KIND_GROUPS = [
        'deposit' => 'عربون',
        'payment' => 'دفعة',
        'completion' => 'دفعة',
        'security' => 'تأمين',
        'fine' => 'غرامة',
        'sale' => 'بيع منتجات',
        'henna' => 'رسم حنة',
        StandaloneEntries::KIND => 'إيراد مستقل',
    ];

    /** Section 3 groups, by the type of the payable paid: fee of an assigned internal user under «فري لانسرز» (team review). */
    public const PAYABLE_GROUPS = [
        'freelancer' => 'فري لانسرز',
        'user_assignment' => 'فري لانسرز',
        'external_payment' => 'مدفوعات خارجية',
        'external_stock' => 'مخزون خارجي',
        'purchase' => 'موردون (مشتريات)',
        'standalone' => 'مصروف مستقل',
        'security_refund' => 'رد تأمين',
    ];

    /** The methods that count in the boxes (BR-093), as values. */
    private static function boxValues(): array
    {
        return array_values(array_map(
            fn (PaymentMethod $m) => $m->value,
            array_filter(PaymentMethod::cases(), fn (PaymentMethod $m) => $m->movesBox()),
        ));
    }

    /**
     * @param  list<string>  $methods  method values; empty = every method
     * @return array{
     *     cards: array<string, int>, pendingCount: int, empty: bool, bookings: int,
     *     sections: array<string, array<string, mixed>>, period: array{from: string, to: string}, branch: ?string
     * }
     */
    public static function build(CarbonImmutable $from, CarbonImmutable $to, ?int $branch, bool $withPending, array $methods): array
    {
        $statuses = $withPending
            ? [TransactionStatus::Confirmed->value, TransactionStatus::Pending->value]
            : [TransactionStatus::Confirmed->value];
        $box = self::boxValues();
        $branches = Branch::query()->when($branch, fn (Builder $q, int $id) => $q->whereKey($id))
            ->orderBy('sort')->orderBy('id')->get(['id', 'name']);

        // every transaction of the period, with the branch and method filters
        $tx = fn () => Transaction::query()
            ->whereDate('box_date', '>=', $from->toDateString())
            ->whereDate('box_date', '<=', $to->toDateString())
            ->when($branch, fn (Builder $q, int $id) => $q->where('branch_id', $id))
            ->when($methods !== [], fn (Builder $q) => $q->whereIn('method', $methods));

        $inConfirmed = fn () => $tx()->where('transactions.direction', TransactionDirection::In->value)
            ->where('transactions.status', TransactionStatus::Confirmed->value);
        $outConfirmed = fn () => $tx()->where('transactions.direction', TransactionDirection::Out->value)
            ->where('transactions.status', TransactionStatus::Confirmed->value);

        // the cards (FSD §9): money in the boxes only, as KPI-05 says
        $received = (int) $inConfirmed()->whereIn('transactions.method', $box)->sum('transactions.amount_fils');   // KPI-05
        $pending = (int) $tx()->where('transactions.direction', TransactionDirection::In->value)
            ->where('transactions.status', TransactionStatus::Pending->value)
            ->whereIn('transactions.method', $box)->sum('transactions.amount_fils');                               // KPI-06
        $paid = (int) $outConfirmed()->whereIn('transactions.method', $box)->sum('transactions.amount_fils');     // KPI-07

        $pendingCount = $tx()->where('transactions.direction', TransactionDirection::In->value)
            ->where('transactions.status', TransactionStatus::Pending->value)->count();              // W-760

        $bookings = BookingAgenda::between(
            BookingAgenda::counted(Booking::query()->when($branch, fn (Builder $q, int $id) => $q->where('bookings.branch_id', $id))),
            $from,
            $to,
        )->orderBy('bookings.list_at')->orderBy('bookings.id')->get();
        $byId = BookingProfit::forMany($bookings);
        $profits = $bookings->map(fn (Booking $b) => $byId[$b->id]);
        $profit = (int) $profits->sum('total');                                                     // KPI-09

        $openPayables = Payable::query()->where('status', PayableStatus::Due->value)
            ->whereDate('due_date', '<=', $to->toDateString())
            ->when($branch, fn (Builder $q, int $id) => $q->whereHas('booking', fn (Builder $b) => $b->where('branch_id', $id)))
            ->selectRaw('COALESCE(SUM(amount_fils - paid_fils), 0) AS s')->value('s');               // KPI-10

        $cards = [
            'received' => $received,
            'pending' => $pending,
            'paid' => $paid,
            'net' => $received - $paid,
            'profit' => $profit,
            'openPayables' => (int) $openPayables,
        ];

        $sections = [
            'revenue' => self::revenueByKind($tx, $statuses, $box, $branches, $from, $to, $withPending),
            'payables' => self::payablesByType($tx, $branches, $from, $to),
            'methods' => self::byMethod($tx, $statuses, $branches, $from, $to),
            'cancelled' => self::cancelled($tx, $branches, $from, $to),
            'profit' => self::profitRows($bookings, $profits),
        ];

        return [
            'cards' => $cards,
            'pendingCount' => $pendingCount,
            'empty' => $bookings->isEmpty() && $pendingCount === 0 && $sections['cancelled']['count'] === 0
                && $sections['methods']['rows'] === [] && $received + $pending + $paid === 0,
            'bookings' => $bookings->count(),
            'sections' => $sections,
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'branch' => $branch,
            'withPending' => $withPending,
        ];
    }

    /** Section 2: the receipts in the boxes, by group, per branch (pending ones only when the filter asks for them). */
    private static function revenueByKind(callable $tx, array $statuses, array $box, $branches, CarbonImmutable $from, CarbonImmutable $to, bool $withPending): array
    {
        $cells = [];
        $rows = $tx()->where('transactions.direction', TransactionDirection::In->value)
            ->whereIn('transactions.status', $statuses)->whereIn('transactions.method', $box)
            ->selectRaw('transactions.kind AS kind, transactions.branch_id AS bid, SUM(transactions.amount_fils) AS s')
            ->groupBy('transactions.kind', 'transactions.branch_id')->toBase()->get();
        foreach ($rows as $r) {
            $group = self::KIND_GROUPS[(string) $r->kind] ?? null;
            if ($group !== null) {
                $cells[$group][(int) $r->bid] = ($cells[$group][(int) $r->bid] ?? 0) + (int) $r->s;
            }
        }

        return self::matrix(array_values(array_unique(array_values(self::KIND_GROUPS))), $cells, $branches, $from, $to, 'in', $withPending);
    }

    /** Section 3: the confirmed payments of payables, by the type of the payable, per branch. */
    private static function payablesByType(callable $tx, $branches, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $cells = [];
        $rows = $tx()->where('transactions.direction', TransactionDirection::Out->value)
            ->where('transactions.status', TransactionStatus::Confirmed->value)
            ->join('payables', 'payables.id', '=', 'transactions.payable_id')
            ->selectRaw('payables.type AS ptype, transactions.branch_id AS bid, SUM(transactions.amount_fils) AS s')
            ->groupBy('payables.type', 'transactions.branch_id')->toBase()->get();
        foreach ($rows as $r) {
            $group = self::PAYABLE_GROUPS[(string) $r->ptype] ?? null;
            if ($group !== null) {
                $cells[$group][(int) $r->bid] = ($cells[$group][(int) $r->bid] ?? 0) + (int) $r->s;
            }
        }

        return self::matrix(array_values(array_unique(array_values(self::PAYABLE_GROUPS))), $cells, $branches, $from, $to, 'out', false);
    }

    /** Section 4: every method, per branch: received, paid, net. Outside-the-box methods are shown here, as the spec says. */
    private static function byMethod(callable $tx, array $statuses, $branches, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $values = array_map(fn (PaymentMethod $m) => $m->value, self::methods());
        $sums = $tx()->whereIn('transactions.method', $values)->whereIn('transactions.status', $statuses)
            ->selectRaw('transactions.method AS m, transactions.branch_id AS bid, transactions.direction AS d, SUM(transactions.amount_fils) AS s')
            ->groupBy('transactions.method', 'transactions.branch_id', 'transactions.direction')->toBase()->get();

        $rows = [];
        foreach (self::methods() as $method) {
            foreach ($branches as $br) {
                $in = (int) $sums->where('m', $method->value)->where('bid', $br->id)->where('d', TransactionDirection::In->value)->sum('s');
                $out = (int) $sums->where('m', $method->value)->where('bid', $br->id)->where('d', TransactionDirection::Out->value)->sum('s');
                if ($in === 0 && $out === 0) {
                    continue;
                }
                $rows[] = [
                    'label' => $method->label().' · '.$br->name,
                    'method' => $method->value,
                    'branch_id' => $br->id,
                    'method_label' => $method->label(),
                    'received' => ['fils' => $in, 'url' => self::link('fin01', $from, $to, $br->id)],
                    'paid' => ['fils' => $out, 'url' => self::link('fin02', $from, $to, $br->id)],
                    'net' => ['fils' => $in - $out, 'url' => null],
                ];
            }
        }

        return ['rows' => $rows, 'from' => $from, 'to' => $to];
    }

    /** Section 5: the cancelled entries, per branch: their number and their total (for information only). */
    private static function cancelled(callable $tx, $branches, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $rows = [];
        $count = 0;
        $total = 0;
        foreach ($branches as $br) {
            $q = $tx()->where('transactions.status', TransactionStatus::Cancelled->value)->where('transactions.branch_id', $br->id);
            $n = (clone $q)->count();
            $sum = (int) (clone $q)->sum('amount_fils');
            $count += $n;
            $total += $sum;
            if ($n > 0) {
                $rows[] = ['label' => $br->name, 'count' => $n, 'fils' => $sum, 'url' => self::link('fin01', $from, $to, $br->id, 'cancelled')];
            }
        }

        return ['rows' => $rows, 'count' => $count, 'fils' => $total];
    }

    /** Section 6: the bookings of the period with their profit (BR-084); the points discount joins with US-086-b. */
    private static function profitRows($bookings, $profits): array
    {
        $rows = [];
        foreach ($bookings as $i => $b) {
            $p = $profits[$i];
            $rows[] = [
                'id' => $b->id,
                'number' => (string) $b->number,
                'date' => $b->list_at ? AmmanTime::date($b->list_at) : '—',
                'type' => $b->type->label(),
                'price' => $p['price'],
                'fines' => $p['fines'],
                'team' => $p['team'],
                'extpay' => $p['extpay'],
                'ext' => $p['ext'],
                'prod' => $p['prod'],
                'points' => $p['pts'],
                'profit' => $p['total'],
            ];
        }

        return ['rows' => $rows, 'total' => array_sum(array_column($rows, 'profit'))];
    }

    /**
     * The workbook (CMP-11 style): one sheet per section, the money as fils in the rows and written as dinars.
     *
     * @param  array<string, mixed>  $report  what build() returned
     * @return list<array{name: string, header: list<string>, rows: list<list<string|int|null>>, money: list<int>}>
     */
    public static function sheets(array $report): array
    {
        $s = $report['sections'];
        $branchNames = $s['revenue']['branches'] ?? [];
        $groupRows = fn (array $section) => array_map(
            fn (array $g) => array_merge([$g['label']], array_column($g['cells'], 'fils'), [$g['total']]),
            $section['groups'],
        );
        $groupHeader = fn (string $first) => array_merge([$first], $branchNames, ['الإجمالي']);
        $moneyCols = fn (int $n) => range(1, $n);

        $cards = $report['cards'];

        return [
            ['name' => 'الملخص', 'header' => ['البطاقة', 'المبلغ'], 'money' => [1], 'rows' => [
                ['المقبوض المؤكد', $cards['received']],
                ['بانتظار التأكيد', $cards['pending']],
                ['المدفوع', $cards['paid']],
                ['صافي الحركة النقدية', $cards['net']],
                ['ربح الحجوزات للفترة', $cards['profit']],
                ['المستحقات المفتوحة', $cards['openPayables']],
            ]],
            ['name' => 'المقبوض حسب النوع', 'header' => $groupHeader('النوع'), 'money' => $moneyCols(count($branchNames) + 1),
                'rows' => $groupRows($s['revenue'])],
            ['name' => 'المدفوع حسب النوع', 'header' => $groupHeader('النوع'), 'money' => $moneyCols(count($branchNames) + 1),
                'rows' => $groupRows($s['payables'])],
            ['name' => 'حسب طريقة الدفع', 'header' => ['الطريقة', 'المقبوض', 'المدفوع', 'الصافي'], 'money' => [1, 2, 3], 'rows' => array_map(
                fn (array $r) => [$r['label'], $r['received']['fils'], $r['paid']['fils'], $r['net']['fils']],
                $s['methods']['rows'],
            )],
            ['name' => 'الحركات الملغاة', 'header' => ['الفرع', 'العدد', 'المجموع'], 'money' => [2], 'rows' => array_map(
                fn (array $r) => [$r['label'], $r['count'], $r['fils']],
                $s['cancelled']['rows'],
            )],
            ['name' => 'ربح الحجوزات', 'header' => ['رقم الحجز', 'التاريخ', 'النوع', 'السعر النهائي', 'الغرامات', 'فري لانسرز', 'مدفوعات خارجية', 'مخزون خارجي', 'منتجات', 'خصم النقاط', 'الربح'],
                'money' => range(3, 10), 'rows' => array_map(
                    fn (array $r) => [$r['number'], $r['date'], $r['type'], $r['price'], $r['fines'], $r['team'], $r['extpay'], $r['ext'], $r['prod'], $r['points'], $r['profit']],
                    $s['profit']['rows'],
                )],
        ];
    }

    /**
     * A section with one row per group and one column per branch, plus the total column.
     *
     * @return array{groups: list<array{label: string, cells: list<array{fils: int, url: ?string}>, total: int}>, branches: list<string>}
     */
    private static function matrix(array $labels, array $cells, $branches, CarbonImmutable $from, CarbonImmutable $to, string $dir, bool $withPending): array
    {
        $groups = [];
        foreach ($labels as $label) {
            $values = [];
            $total = 0;
            foreach ($branches as $br) {
                $fils = (int) ($cells[$label][$br->id] ?? 0);
                $total += $fils;
                $values[] = ['fils' => $fils, 'url' => $dir === 'in'
                    ? self::link('fin01', $from, $to, $br->id, $withPending ? null : 'confirmed')
                    : self::link('fin02', $from, $to, $br->id)];
            }
            $groups[] = ['label' => $label, 'cells' => $values, 'total' => $total];
        }

        return ['groups' => $groups, 'branches' => $branches->pluck('name')->all()];
    }

    /** A link into FIN-01 or FIN-02 with the period and the branch (the cell's kind and method are not URL filters yet). */
    private static function link(string $route, CarbonImmutable $from, CarbonImmutable $to, int $branch, ?string $status = null): string
    {
        $query = array_filter(['from' => $from->toDateString(), 'to' => $to->toDateString(), 'branch' => $branch, 'status' => $status]);

        return route($route, $query);
    }
}
