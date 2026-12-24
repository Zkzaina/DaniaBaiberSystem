<?php

namespace App\Livewire\Catalogue;

use App\Enums\ProductKind;
use App\Enums\Role;
use App\Livewire\Catalogue\Concerns\WithCatalogueList;
use App\Livewire\Concerns\WithList;
use App\Models\Product;
use App\Models\StockLocation;
use App\Support\Lists\Column;
use App\Support\Lists\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Component;

/**
 * INV-03 · المنتجات (US-027): SA, AD and EM; WH never. Search in the Arabic and English names; filters «النوع»,
 * «الموقع», «الكمية صفر» (ready products with none left, AC-1), «يظهر على الموقع» and «الحالة» («نشط» by default);
 * sort by name, quantity, cost or a branch price; export «المنتجات». A row opens INV-04; «⋮» «+ أمر شراء»
 * (SUP-05, «قيد البناء» until US-033), «تعطيل» (C-504) or «تفعيل», «حذف» (E-501).
 */
class ProductsPage extends Component
{
    use WithCatalogueList, WithList { listView as baseListView; }

    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    protected function catalogueModel(): string
    {
        return Product::class;
    }

    protected function listName(): string
    {
        return 'المنتجات';
    }

    protected function listQuery(): Builder
    {
        return $this->catalogueQuery()->with('location');
    }

    protected function listColumns(): array
    {
        return [
            Column::make('name', 'الاسم')->sortable('products.name'),
            Column::make('kind', 'النوع')->value(fn ($p) => $p->kind->label()),
            Column::make('location', 'الموقع')->value(fn ($p) => $p->location?->name),
            // a made-to-order product has no quantity in the list or the export
            Column::make('quantity', 'الكمية')->number()->sortable('products.quantity')->value(fn ($p) => $p->isReady() ? $p->quantity : null),
            Column::make('avg_cost_fils', 'متوسط التكلفة')->money()->sortable('products.avg_cost_fils'),
            ...$this->priceColumns('سعر البيع — '),
            $this->websiteColumn(),
            $this->statusColumn(),
        ];
    }

    /** The prototype's export: the English name after the name, then the list's columns. */
    protected function listExportColumns(): array
    {
        $cols = $this->listColumns();

        return [$cols[0], Column::make('name_en', 'الاسم بالإنجليزية')->exportOnly(), ...array_slice($cols, 1)];
    }

    protected function listSearchColumns(): array
    {
        return ['products.name', 'products.name_en'];
    }

    protected function listFilters(): array
    {
        return [
            Filter::multi('kind', 'النوع', ProductKind::options())
                ->using(fn (Builder $q, array $v) => $q->whereIn('products.kind', $v)),
            Filter::multi('loc', 'الموقع', StockLocation::choices())
                ->using(fn (Builder $q, array $v) => $q->whereIn('products.location_id', $v)),
            Filter::flag('zero', 'الكمية صفر', fn (Builder $q) => $q->outOfStock()),
            $this->websiteFilter('يظهر على الموقع'),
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

    /** With no product at all, the empty state shows even under the default «نشط» filter. */
    public function listView(): array
    {
        $view = $this->baseListView();
        if ($view['total'] === 0 && ! Product::query()->exists()) {
            $view['narrowed'] = false;
        }

        return $view;
    }

    public function render()
    {
        return view('livewire.catalogue.products')
            ->layout('components.layouts.app', ['title' => 'المنتجات', 'screen' => 'INV-03']);
    }
}
