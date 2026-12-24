<?php

namespace App\Livewire\Catalogue;

use App\Enums\Role;
use App\Livewire\Catalogue\Concerns\WithCatalogueList;
use App\Livewire\Concerns\WithList;
use App\Models\Package;
use App\Support\Lists\Column;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

/**
 * CAT-05 · الباقات (US-025): SA, AD and EM; WH never. As CAT-01, with «عدد العناصر» and «سعر الباقة» per branch;
 * a package holding an inactive item carries ⚠ with W-651 as its tooltip and accessible label (AC-3; on a phone
 * the ⚠ shows the text on tap). Search in the names; filters «الحالة» («نشط» by default) and «على الموقع»; export
 * «الباقات». A row and «⋮» «تعديل» open CAT-06; «نسخ» opens an unsaved copy with the lines.
 */
class PackagesPage extends Component
{
    use WithCatalogueList, WithList { listView as baseListView; }

    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    protected function catalogueModel(): string
    {
        return Package::class;
    }

    protected function listName(): string
    {
        return 'الباقات';
    }

    protected function listQuery(): Builder
    {
        return $this->catalogueQuery()->with('items')->withCount('items');
    }

    protected function listColumns(): array
    {
        return [
            Column::make('name', 'الاسم')->sortable('packages.name'),
            Column::make('items_count', 'عدد العناصر')->number()->sortable('items_count'),
            ...$this->priceColumns('سعر الباقة — '),
            $this->websiteColumn(),
            $this->statusColumn(),
        ];
    }

    /** The prototype's export: name, English name, number of items, the package prices, website, status. */
    protected function listExportColumns(): array
    {
        [$name, $count] = $this->listColumns();

        return [
            $name,
            Column::make('name_en', 'الاسم بالإنجليزية')->exportOnly(),
            $count,
            ...$this->priceColumns('سعر الباقة — '),
            $this->websiteColumn(),
            $this->statusColumn(),
        ];
    }

    protected function listSearchColumns(): array
    {
        return ['packages.name', 'packages.name_en'];
    }

    protected function listFilters(): array
    {
        return [$this->statusFilter(), $this->websiteFilter()];
    }

    protected function listDefaultSort(): array
    {
        return ['name', 'asc'];
    }

    /** With no package at all, the empty state shows even under the default «نشط» filter. */
    public function listView(): array
    {
        $view = $this->baseListView();
        if ($view['total'] === 0 && ! Package::query()->exists()) {
            $view['narrowed'] = false;
        }

        return $view;
    }

    public function render()
    {
        return view('livewire.catalogue.packages')
            ->layout('components.layouts.app', ['title' => 'الباقات', 'screen' => 'CAT-05']);
    }
}
