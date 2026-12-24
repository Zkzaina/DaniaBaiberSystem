<?php

namespace App\Livewire\Suppliers;

use App\Enums\Role;
use App\Livewire\Concerns\WithList;
use App\Models\Supplier;
use App\Support\Audit;
use App\Support\Lists\Column;
use App\Support\Lists\Filter;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

/**
 * SUP-01 · الموردون (US-031): search by name, number and «ما يورّده», filters «له متبقٍ» and status, sort by name
 * and remaining, pages, export (CMP-02, 03, 11) with the due and paid totals, and the row «⋮»: «تعديل»,
 * «اتصال», «واتساب», «تعطيل»/«تفعيل», «حذف». SA, AD and EM; WH never. A row opens SUP-03 («قيد البناء» until
 * US-032). The balance reads Supplier::withBalance(): 0 until payables exist (US-034-c, US-033).
 */
class SuppliersPage extends Component
{
    use WithList;

    /** Every request, Livewire's included: never for WH (SUP-01). */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    protected function listName(): string
    {
        return 'الموردون';
    }

    protected function listQuery(): Builder
    {
        return Supplier::withBalance(Supplier::query()->select('suppliers.*'));
    }

    protected function listColumns(): array
    {
        return [
            Column::make('name', 'الاسم')->sortable('suppliers.name'),
            Column::make('supplies', 'ما يورّده'),
            Column::make('phone', 'الرقم')->value(fn ($s) => Phone::format($s->phone)),
            Column::make('remaining_fils', 'المتبقي المستحق له')->money()->sortable(),
            Column::make('is_active', 'الحالة')->value(fn ($s) => $s->is_active === null ? null : ($s->is_active ? 'نشط' : 'معطّل')),
        ];
    }

    /** CMP-11 «الموردون» adds the total due and paid (SUP-01), in the prototype's order, and a totals row. */
    protected function listExportColumns(): array
    {
        [$name, $supplies, $phone, , $status] = $this->listColumns();

        return [
            $name, $supplies, $phone,
            Column::make('due_fils', 'إجمالي المستحق')->money()->exportOnly(),
            Column::make('paid_fils', 'المدفوع')->money()->exportOnly(),
            Column::make('remaining_fils', 'المتبقي')->money(),
            $status,
        ];
    }

    /** The rows, then «الإجمالي» with the sums of due, paid and remaining (prototype). */
    protected function listExportRows(Builder $query): iterable
    {
        $sum = ['due_fils' => 0, 'paid_fils' => 0, 'remaining_fils' => 0];
        foreach ($query->lazy(500) as $row) {
            foreach ($sum as $k => $v) {
                $sum[$k] = $v + (int) $row->{$k};
            }
            yield $row;
        }

        yield (new Supplier)->forceFill(['name' => 'الإجمالي', 'is_active' => null] + $sum);
    }

    protected function listSearchColumns(): array
    {
        return ['suppliers.name', 'suppliers.phone', 'suppliers.supplies'];
    }

    protected function listFilters(): array
    {
        return [
            Filter::flag('rem', 'له متبقٍ', fn (Builder $q) => $q->where(Supplier::balanceSub('amount_fils - paid_fils'), '>', 0)),
            Filter::multi('st', 'الحالة', ['on' => 'نشط', 'off' => 'معطّل'])
                ->using(fn (Builder $q, array $v) => count($v) === 1 ? $q->where('suppliers.is_active', reset($v) === 'on') : $q),
        ];
    }

    protected function listDefaultSort(): array
    {
        return ['name', 'asc'];
    }

    /** The row's supplier, or E-904. */
    private function findSupplier(int $id): ?Supplier
    {
        $s = Supplier::find($id);
        if (! $s) {
            $this->toast(msg('E-904'), 'e');
        }

        return $s;
    }

    /** «⋮» → «تعطيل» (after C-603, asked in the page) and «تفعيل»: one audit line «تعطيل»/«تفعيل». */
    public function setActive(int $id, bool $active): void
    {
        $s = $this->findSupplier($id);
        if (! $s || $s->is_active === $active) {
            return;
        }

        try {
            // a direct update: the line is «تعطيل» or «تفعيل», not a «تعديل» of the field
            Supplier::whereKey($s->id)->update(['is_active' => $active, 'version' => DB::raw('version + 1'), 'updated_at' => now()]);
            Audit::log($active ? 'activate' : 'disable', $s, [Audit::row('الحالة', $active ? 'معطّل' : 'نشط', $active ? 'نشط' : 'معطّل')]);
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }

        $this->toast(msg($active ? 'S-353' : 'S-352', ['الاسم' => $s->name]));
    }

    /** «⋮» → «حذف», before C-002: E-601 when he has movements (A-81), as the prototype. */
    public function canDelete(int $id): bool
    {
        $s = $this->findSupplier($id);
        if ($s && $s->hasMovements()) {
            $this->toast(msg('E-601'), 'e');

            return false;
        }

        return (bool) $s;
    }

    /** «⋮» → «حذف» (after C-002): refused with E-601 when he has movements; else to the trash. */
    public function delete(int $id): void
    {
        $s = $this->findSupplier($id);
        if (! $s) {
            return;
        }
        if ($s->hasMovements()) {
            $this->toast(msg('E-601'), 'e');

            return;
        }

        try {
            $s->delete();
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }

        $this->toast(msg('S-002'));
    }

    /** SUP-02 saved: the list shows the change. */
    #[On('supplier-saved')]
    public function refreshList(): void {}

    public function render()
    {
        return view('livewire.suppliers.suppliers')
            ->layout('components.layouts.app', ['title' => 'الموردون', 'screen' => 'SUP-01']);
    }
}
