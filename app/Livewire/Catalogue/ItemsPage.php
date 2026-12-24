<?php

namespace App\Livewire\Catalogue;

use App\Enums\Role;
use App\Livewire\Catalogue\Concerns\WithCatalogueList;
use App\Livewire\Concerns\WithList;
use App\Models\InventoryItem;
use App\Models\StockLocation;
use App\Support\Lists\Column;
use App\Support\Lists\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Component;

/**
 * INV-01 · الأغراض (US-026): SA, AD and EM; WH never (it uses WH-06). Search in the Arabic and English names;
 * filters «الموقع», «يُؤجَّر» and «الحالة» («نشط» by default); sort by name, quantity or a branch price; export
 * «الأغراض» with the English name and the notes. A row opens INV-02; «⋮» «تعطيل» (C-504) or «تفعيل», «حذف» (E-501).
 */
class ItemsPage extends Component
{
    use WithCatalogueList, WithList { listView as baseListView; }

    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    protected function catalogueModel(): string
    {
        return InventoryItem::class;
    }

    protected function listName(): string
    {
        return 'الأغراض';
    }

    protected function listQuery(): Builder
    {
        return $this->catalogueQuery()->with('location');
    }

    protected function listColumns(): array
    {
        return [
            Column::make('name', 'الاسم')->sortable('inventory_items.name'),
            Column::make('location', 'الموقع')->value(fn ($i) => $i->location?->name),
            Column::make('quantity', 'الكمية الكلية')->number()->sortable('inventory_items.quantity'),
            Column::make('is_rentable', 'يُؤجَّر')->value(fn ($i) => $i->is_rentable ? 'نعم' : 'لا'),
            ...$this->priceColumns(),
            $this->statusColumn(),
        ];
    }

    /** The prototype's export: the English name after the name, the prices as «السعر — {الفرع}», the notes last. */
    protected function listExportColumns(): array
    {
        $cols = $this->listColumns();

        return [
            $cols[0],
            Column::make('name_en', 'الاسم بالإنجليزية')->exportOnly(),
            $cols[1], $cols[2], $cols[3],
            ...$this->priceColumns('السعر — '),
            $this->statusColumn(),
            Column::make('notes', 'ملاحظات')->exportOnly(),
        ];
    }

    protected function listSearchColumns(): array
    {
        return ['inventory_items.name', 'inventory_items.name_en'];
    }

    protected function listFilters(): array
    {
        return [
            Filter::multi('loc', 'الموقع', StockLocation::choices())
                ->using(fn (Builder $q, array $v) => $q->whereIn('inventory_items.location_id', $v)),
            Filter::one('rent', 'يُؤجَّر', ['y' => 'نعم', 'n' => 'لا'])
                ->using(fn (Builder $q, array $v) => $q->where('inventory_items.is_rentable', reset($v) === 'y')),
            $this->statusFilter(),
        ];
    }

    protected function listDefaultSort(): array
    {
        return ['name', 'asc'];
    }

    protected function activeMessage(bool $active, Model $row): string
    {
        return msg('S-504');
    }

    protected function usedMessage(): string
    {
        return msg('E-501');
    }

    /** With no item at all, the empty state shows even under the default «نشط» filter. */
    public function listView(): array
    {
        $view = $this->baseListView();
        if ($view['total'] === 0 && ! InventoryItem::query()->exists()) {
            $view['narrowed'] = false;
        }

        return $view;
    }

    public function render()
    {
        return view('livewire.catalogue.items')
            ->layout('components.layouts.app', ['title' => 'الأغراض', 'screen' => 'INV-01']);
    }
}
