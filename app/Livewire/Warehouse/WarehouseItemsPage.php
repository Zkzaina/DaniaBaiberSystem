<?php

namespace App\Livewire\Warehouse;

use App\Enums\Role;
use App\Livewire\Concerns\WithList;
use App\Models\WarehouseStockRow;
use App\Support\Lists\Column;
use App\Support\Lists\Filter;
use App\Support\WarehouseStock;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

/**
 * WH-06 · أغراض المستودع (US-058): a read-only list for WH, AD and SA (EM uses INV-01 and INV-03) of the items,
 * products and koshas located in «المستودع» with their quantities, with no price or cost anywhere in the response
 * (BR-004, BR-060). Search in the name (CMP-02 folding), filter «النوع», sort by name or quantity, CMP-03 paging.
 * The only row action is the photo zoom: no «⋮», no bulk action, no export, no audit line.
 */
class WarehouseItemsPage extends Component
{
    use WithList;

    public const ROLES = [Role::SA, Role::AD, Role::WH];

    public function boot(): void
    {
        abort_unless(auth()->check() && in_array(auth()->user()->role, self::ROLES, true), 403);
    }

    protected function listName(): string
    {
        return 'أغراض المستودع';
    }

    protected function listQuery(): Builder
    {
        return WarehouseStockRow::query();
    }

    protected function listColumns(): array
    {
        return [
            Column::make('name', 'الاسم')->sortable('warehouse_stock.name'),
            Column::make('type', 'النوع')->value(fn (WarehouseStockRow $r) => $r->typeLabel()),
            Column::make('quantity', 'الكمية')->number()->sortable('warehouse_stock.quantity'),
        ];
    }

    protected function listSearchColumns(): array
    {
        return ['warehouse_stock.name', 'warehouse_stock.name_en'];
    }

    protected function listFilters(): array
    {
        return [
            Filter::multi('type', 'النوع', WarehouseStock::types())
                ->using(fn (Builder $q, array $v) => $q->whereIn('warehouse_stock.type', $v)),
        ];
    }

    protected function listDefaultSort(): array
    {
        return ['name', 'asc'];
    }

    /** WH-06 has no «تصدير» (FSD), so the server refuses one too. */
    protected function canExport(): bool
    {
        return false;
    }

    public function render()
    {
        return view('livewire.warehouse.items')
            ->layout('components.layouts.app', ['title' => 'أغراض المستودع', 'screen' => 'WH-06']);
    }
}
