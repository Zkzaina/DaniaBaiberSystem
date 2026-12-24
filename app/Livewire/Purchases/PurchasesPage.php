<?php

namespace App\Livewire\Purchases;

use App\Enums\PayableType;
use App\Enums\PurchaseStatus;
use App\Enums\Role;
use App\Livewire\Concerns\WithList;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Support\Lists\Column;
use App\Support\Lists\Filter;
use App\Support\PurchaseOrders;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Throwable;

/**
 * SUP-04 · المشتريات (US-033): purchase orders, newest first. Search by number, supplier or product name; filters
 * supplier, «حالة الاستلام», «حالة الدفع» and «الفترة» (E-016). A row opens SUP-05; «⋮» «إلغاء الأمر» only while
 * awaiting (C-601, E-602, S-603). «تصدير» «المشتريات» has one row per line. SA, AD and EM; WH never.
 */
class PurchasesPage extends Component
{
    use WithList;

    /** The SQL of «حالة الدفع» (Purchase::payState): due, part, paid, cancelled. */
    private const PAY_KEY = "CASE WHEN pay.id IS NULL THEN 'none' WHEN pay.status = 'cancelled' THEN 'cancelled'"
        ." WHEN pay.status = 'paid' THEN 'paid' WHEN pay.paid_fils > 0 THEN 'part' ELSE 'due' END";

    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    protected function listName(): string
    {
        return 'المشتريات';
    }

    protected function listQuery(): Builder
    {
        return Purchase::query()
            ->select('purchases.*')
            ->selectRaw('suppliers.name AS supplier_name')
            ->selectRaw(self::PAY_KEY.' AS pay_key')
            ->join('suppliers', 'suppliers.id', '=', 'purchases.supplier_id')
            ->leftJoin('payables as pay', fn ($j) => $j->on('pay.purchase_id', '=', 'purchases.id')->where('pay.type', PayableType::Purchase->value))
            ->withCount('lines')
            ->with('payable');
    }

    protected function listColumns(): array
    {
        return [
            Column::make('number', 'الرقم')->sortable('purchases.number'),
            Column::make('order_date', 'التاريخ')->date()->sortable('purchases.order_date'),
            Column::make('supplier_name', 'المورد')->sortable('suppliers.name'),
            Column::make('lines_count', 'عدد الأصناف')->number(),
            Column::make('total_fils', 'الإجمالي')->money()->sortable('purchases.total_fils'),
            Column::make('expected_date', 'التاريخ المتوقع')->date()->sortable('purchases.expected_date'),
            Column::make('status', 'حالة الاستلام')->value(fn ($p) => $p->status?->label()),
            Column::make('pay_key', 'حالة الدفع')->value(fn ($p) => $p->payState()[1]),
        ];
    }

    /** CMP-11 «المشتريات»: one row per line, as the prototype. */
    protected function listExportColumns(): array
    {
        return [
            Column::make('number', 'الرقم'),
            Column::make('order_date', 'التاريخ')->date(),
            Column::make('supplier', 'المورد'),
            Column::make('product', 'المنتج'),
            Column::make('qty', 'الكمية')->number(),
            Column::make('unit_cost_fils', 'سعر الوحدة')->money(),
            Column::make('total_fils', 'إجمالي السطر')->money(),
            Column::make('expected_date', 'التاريخ المتوقع')->date(),
            Column::make('status', 'حالة الاستلام'),
            Column::make('pay', 'حالة الدفع'),
        ];
    }

    protected function listExportRows(Builder $query): iterable
    {
        foreach ($query->with('lines.product')->lazy(200) as $p) {
            foreach ($p->lines as $l) {
                yield (object) [
                    'number' => $p->number, 'order_date' => $p->order_date, 'supplier' => $p->supplier_name,
                    'product' => $l->product?->name, 'qty' => $l->qty, 'unit_cost_fils' => $l->unit_cost_fils,
                    'total_fils' => $l->total_fils, 'expected_date' => $p->expected_date,
                    'status' => $p->status->label(), 'pay' => $p->payState()[1],
                ];
            }
        }
    }

    protected function listSearchColumns(): array
    {
        return [
            'purchases.number', 'suppliers.name',
            '(SELECT GROUP_CONCAT(pr.name SEPARATOR \' \') FROM purchase_lines pl JOIN products pr ON pr.id = pl.product_id WHERE pl.purchase_id = purchases.id)',
        ];
    }

    protected function listFilters(): array
    {
        return [
            Filter::multi('sup', 'المورد', Supplier::withTrashed()->whereIn('id', Purchase::query()->select('supplier_id'))->orderBy('name')->pluck('name', 'id')->all())
                ->using(fn (Builder $q, array $v) => $q->whereIn('purchases.supplier_id', array_map('intval', $v))),
            Filter::multi('st', 'حالة الاستلام', PurchaseStatus::options())
                ->using(fn (Builder $q, array $v) => $q->whereIn('purchases.status', $v)),
            Filter::multi('pay', 'حالة الدفع', ['due' => 'غير مدفوع', 'part' => 'مدفوع جزئياً', 'paid' => 'مدفوع', 'cancelled' => 'ملغى'])
                ->using(fn (Builder $q, array $v) => $q->whereIn(DB::raw(self::PAY_KEY), $v)),
            Filter::period('per', 'الفترة')->using(fn (Builder $q, array $v) => $q
                ->when($v['from'] ?? '', fn ($q, $f) => $q->where('purchases.order_date', '>=', $f))
                ->when($v['to'] ?? '', fn ($q, $t) => $q->where('purchases.order_date', '<=', $t))),
        ];
    }

    protected function listDefaultSort(): array
    {
        return ['order_date', 'desc'];
    }

    /** «⋮» → «إلغاء الأمر» (after C-601): E-605 once received, E-602 with payments, else S-603 and N-18. */
    public function cancel(int $id): void
    {
        try {
            $refused = PurchaseOrders::cancel($id, auth()->user());
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }

        $refused ? $this->toast(msg($refused), 'e') : $this->toast(msg('S-603'));
    }

    public function render()
    {
        return view('livewire.purchases.purchases')
            ->layout('components.layouts.app', ['title' => 'المشتريات', 'screen' => 'SUP-04']);
    }
}
