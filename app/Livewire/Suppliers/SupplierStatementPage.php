<?php

namespace App\Livewire\Suppliers;

use App\Enums\Role;
use App\Livewire\Concerns\TracksSupplierItems;
use App\Livewire\Concerns\WithPrint;
use App\Livewire\Finance\Concerns\PaysPayables;
use App\Models\BookingItem;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Support\AmmanTime;
use App\Support\Audit;
use App\Support\AuditHistory;
use App\Support\Money;
use App\Support\Printing\PrintDocument;
use App\Support\SupplierItems;
use App\Support\SupplierPayments;
use App\Support\SupplierStatement;
use App\Support\Xlsx;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

/**
 * SUP-03 · كشف المورد (US-032): the statement of one supplier, with the tabs «الكشف», «حجوزات قادمة», «المشتريات» and
 * «السجل» (SA and AD only, CMP-15). SA, AD and EM; WH never.
 *
 * «الكشف» is the ledger of his dues and payments with the balance after each line (BR-160). «تسجيل دفعة للمورد» opens the
 * window of FIN-02 (PaysPayables) and spreads the amount over his open dues, oldest first (A-79, SupplierPayments).
 * «تأشير مؤكد» on a booking's item is the action of US-028 (TracksSupplierItems). «طباعة الكشف» and «تصدير» hold the
 * lines of the period filter, the same numbers as the screen.
 */
class SupplierStatementPage extends Component
{
    use PaysPayables, TracksSupplierItems {
        confirmSupplier as private confirmSupplierItem;
    }
    use WithPrint { openPrint as private openPreview; }

    public const TABS = ['statement' => 'الكشف', 'upcoming' => 'حجوزات قادمة', 'purchases' => 'المشتريات', 'log' => 'السجل'];

    #[Locked]
    public int $supplierId;

    public string $tab = 'statement';

    /** The period filter, as typed (dd/mm/yyyy). An empty end is open. */
    public string $from = '';

    public string $to = '';

    /** The window's title and the name for the C-602 question; set for «تسجيل دفعة للمورد», null for FIN-02's windows. */
    public ?string $payTitle = null;

    public ?string $payConfirm = null;

    /** Every request, Livewire's included: never for WH. */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    public function mount(int $supplier): void
    {
        $this->supplierId = $supplier;
    }

    /** SUP-02 saved («تعديل»): the statement shows the change. */
    #[On('supplier-saved')]
    public function refreshSupplier(): void {}

    /** The tabs this user sees: «السجل» for SA and AD only (CMP-15). */
    public function tabs(): array
    {
        return AuditHistory::allows(auth()->user()) ? self::TABS : array_diff_key(self::TABS, ['log' => true]);
    }

    public function show(string $tab): void
    {
        $this->tab = array_key_exists($tab, $this->tabs()) ? $tab : 'statement';
    }

    public function supplier(): ?Supplier
    {
        return Supplier::query()->find($this->supplierId);
    }

    /** A day of the statement as shown, dd/mm/yyyy. */
    public static function day(string $day): string
    {
        return AmmanTime::date(CarbonImmutable::parse($day, AmmanTime::ZONE));
    }

    /**
     * The period filter: from and to (either may be empty) and the message for a wrong date (E-005) or an end before the
     * start (E-016). Empty filters mean every line.
     *
     * @return array{from: ?CarbonImmutable, to: ?CarbonImmutable, error: ?string}
     */
    public function period(): array
    {
        $from = trim($this->from) === '' ? null : AmmanTime::parseDate($this->from);
        $to = trim($this->to) === '' ? null : AmmanTime::parseDate($this->to);

        $error = null;
        if ((trim($this->from) !== '' && $from === null) || (trim($this->to) !== '' && $to === null)) {
            $error = msg('E-005');
        } elseif ($from !== null && $to !== null && $to->lessThan($from)) {
            $error = msg('E-016');
        }

        return ['from' => $from, 'to' => $to, 'error' => $error];
    }

    /** The lines the period leaves, with the balance each has after every line before it. */
    private function shownLines(Supplier $supplier): array
    {
        $period = $this->period();

        return SupplierStatement::inPeriod(SupplierStatement::lines($supplier), $period['from'], $period['to']);
    }

    /* ---------- «تسجيل دفعة للمورد» (#4) ---------- */

    /** Opens the window with the whole balance as the amount. Refused (E-905) when nothing is owed. */
    public function openSupplierPay(): void
    {
        $supplier = $this->supplier();
        if (! $supplier || $supplier->balance() <= 0) {
            $this->toast(msg('E-905'), 'e', true);

            return;
        }

        $this->resetPay();
        $this->payAmount = Money::forInput($supplier->balance());
        $this->payBranch = (string) (auth()->user()->branch_id ?? '');
        $this->payTitle = 'تسجيل دفعة للمورد';
        $this->payConfirm = $supplier->name;
        $this->payOpen = true;
    }

    public function closePay(): void
    {
        $this->payTitle = null;
        $this->payConfirm = null;
        $this->payOpen = false;
        $this->resetPay();
    }

    /** «تسجيل» after C-602: the checks of the window, then SupplierPayments spreads the amount. */
    public function confirmPay(): void
    {
        $this->resetErrorBag();

        $amount = Money::parse($this->payAmount);
        if (trim($this->payAmount) === '') {
            $this->addError('payAmount', msg('E-001'));
        } elseif ($amount === null || $amount <= 0) {
            $this->addError('payAmount', msg('E-003'));
        }

        $at = $this->paidAt();
        if ($this->payBranch === '') {
            $this->addError('payBranch', msg('E-001'));
        }
        if ($at === null) {
            $this->addError('payDate', trim($this->payDate) === '' ? msg('E-001') : msg('E-005'));
            if (AmmanTime::parseTime($this->payTime) === null) {
                $this->addError('payTime', trim($this->payTime) === '' ? msg('E-001') : msg('E-006'));
            }
        }
        if ($this->payBy === '') {
            $this->addError('payBy', msg('E-001'));
        }
        if (mb_strlen($this->payNote) > 255) {
            $this->addError('payNote', msg('E-009', ['الحد' => 255]));
        }
        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        $supplier = $this->supplier();
        if (! $supplier) {
            $this->closePay();
            $this->toast(msg('E-904'), 'e', true);

            return;
        }

        try {
            $refused = SupplierPayments::pay(
                $supplier, $amount, $this->payMethod, (int) $this->payBranch, $at, (int) $this->payBy,
                trim($this->payNote) ?: null, auth()->user(),
            );
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }

        if ($refused !== null) {
            $this->refusedPay($refused);

            return;
        }

        $this->closePay();
        $this->toast(msg('S-604'));
    }

    /* ---------- «حجوزات قادمة» (#6) ---------- */

    /** His items of the bookings from today on, soonest first; an item with no date comes last. */
    public function upcoming(): Collection
    {
        $today = CarbonImmutable::now(AmmanTime::ZONE)->startOfDay();

        return SupplierItems::query()
            ->where('booking_items.supplier_id', $this->supplierId)
            ->where(fn ($q) => $q->whereNull('bookings.list_at')->orWhere('bookings.list_at', '>=', $today))
            ->select('booking_items.*')
            ->with('booking:id,number,status,list_at')
            ->orderByRaw('bookings.list_at IS NULL')
            ->orderBy('bookings.list_at')
            ->orderBy('booking_items.id')
            ->get();
    }

    /** «تأشير مؤكد» (#6): only for an item of this supplier; the rule and the audit line are US-028's. */
    public function confirmSupplier(int $id): void
    {
        $owned = BookingItem::query()->whereKey($id)->where('supplier_id', $this->supplierId)->exists();
        if (! $owned) {
            $this->toast(msg('E-904'), 'e', true);

            return;
        }

        $this->confirmSupplierItem($id);
    }

    /** Nothing on SUP-03 moves an item to its next state, so this message is not shown. */
    protected function supplierItemMoved(): string
    {
        return 'S-505';
    }

    /* ---------- «المشتريات» ---------- */

    /** His purchase orders, newest first. */
    public function purchases(): Collection
    {
        return Purchase::query()->where('supplier_id', $this->supplierId)
            ->orderByDesc('order_date')->orderByDesc('id')->get();
    }

    /* ---------- «طباعة الكشف» (CMP-12) and «تصدير» (CMP-11) ---------- */

    /** Nothing to print: E-019 (prototype); a wrong period is shown on its field. */
    public function openPrint(): void
    {
        $period = $this->period();
        if ($period['error'] !== null) {
            $this->toast($period['error'], 'e');

            return;
        }
        $supplier = $this->supplier();
        if (! $supplier || $this->shownLines($supplier) === []) {
            $this->toast(msg('E-019'), 'e');

            return;
        }

        $this->openPreview();
    }

    /** The lines of the period, with his name and the figures; nothing about a customer. */
    protected function printDocument(): PrintDocument
    {
        $supplier = Supplier::findOrFail($this->supplierId);
        $period = $this->period();
        $title = 'كشف '.$supplier->name;
        if ($period['from'] !== null) {
            $title .= ' — '.AmmanTime::date($period['from']).' إلى '.AmmanTime::date($period['to'] ?? CarbonImmutable::now(AmmanTime::ZONE));
        }

        return new PrintDocument(
            title: $title,
            html: view('print.supplier-statement', [
                'supplier' => $supplier,
                'lines' => $this->shownLines($supplier),
                'figures' => SupplierStatement::figures($supplier),
            ])->render(),
            filename: $this->statementName(),
            entity: $supplier,
        );
    }

    /** «تصدير»: the lines of the period, in the statement's columns; the file name is «كشف_{الاسم}_{yyyy-mm-dd}.xlsx». */
    public function export()
    {
        $period = $this->period();
        if ($period['error'] !== null) {
            $this->toast($period['error'], 'e');

            return null;
        }

        $supplier = $this->supplier();
        $rows = $supplier ? $this->shownLines($supplier) : [];
        if ($rows === []) {
            $this->toast(msg('E-019'), 'e');

            return null;
        }
        if (count($rows) > SupplierStatement::MAX_EXPORT_ROWS) {
            $this->toast(msg('E-020'), 'e');

            return null;
        }

        $file = $this->statementName().'_'.CarbonImmutable::now(AmmanTime::ZONE)->format('Y-m-d').'.xlsx';
        $path = tempnam(sys_get_temp_dir(), 'dania-xlsx');

        try {
            Xlsx::writeSheets($path, [[
                'name' => 'الكشف',
                'header' => ['التاريخ', 'البيان', 'المستحق', 'المدفوع', 'الرصيد بعد الحركة'],
                'money' => [2, 3, 4],
                'rows' => SupplierStatement::exportRows($rows),
            ]]);
        } catch (Throwable $e) {
            report($e);
            @unlink($path);
            $this->toast(msg('E-900'), 'e');

            return null;
        }

        Audit::log(Audit::EXPORT, null, [
            'list' => 'SUP-03',
            'supplier' => $supplier->name,
            'period' => $period['from'] ? AmmanTime::date($period['from']).' - '.AmmanTime::date($period['to'] ?? CarbonImmutable::now(AmmanTime::ZONE)) : 'الكل',
            'rows' => count($rows),
        ]);

        $this->toast(msg('S-003'));

        return response()->streamDownload(function () use ($path) {
            readfile($path);
            @unlink($path);
        }, $file, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /** The file name without its extension: «كشف_{الاسم}», the signs a file name cannot hold removed. */
    private function statementName(): string
    {
        return 'كشف_'.trim(preg_replace('~[\\\\/:*?"<>|]+~u', ' ', (string) Supplier::query()->whereKey($this->supplierId)->value('name')));
    }

    public function render()
    {
        $supplier = $this->supplier();
        if (! array_key_exists($this->tab, $this->tabs())) {
            $this->tab = 'statement';
        }

        return view('livewire.suppliers.statement', [
            'supplier' => $supplier,
            'figures' => $supplier ? SupplierStatement::figures($supplier) : [],
            'rows' => $supplier ? $this->shownLines($supplier) : [],
            'period' => $this->period(),
        ])->layout('components.layouts.app', ['title' => $supplier?->name ?? 'كشف المورد', 'screen' => 'SUP-03']);
    }
}
