<?php

namespace App\Livewire\Catalogue;

use App\Enums\Role;
use App\Livewire\Catalogue\Concerns\WithCatalogueList;
use App\Livewire\Concerns\WithList;
use App\Models\Service;
use App\Support\Lists\Column;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

/**
 * CAT-01 · الخدمات (US-023): SA, AD and EM; WH never. Search in the Arabic and English names; filters «الحالة»
 * («نشط» by default) and «على الموقع»; sort by name or a branch price; export with the same columns (CMP-11).
 * A row and «⋮» «تعديل» open CAT-02; «نسخ» opens an unsaved copy.
 */
class ServicesPage extends Component
{
    use WithCatalogueList, WithList { listView as baseListView; }

    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    protected function catalogueModel(): string
    {
        return Service::class;
    }

    protected function listName(): string
    {
        return 'الخدمات';
    }

    protected function listQuery(): Builder
    {
        return $this->catalogueQuery();
    }

    protected function listColumns(): array
    {
        return [
            Column::make('name', 'الاسم بالعربية')->sortable('services.name'),
            ...$this->priceColumns(),
            $this->websiteColumn(),
            $this->statusColumn(),
        ];
    }

    /** The prototype's export: the Arabic and English names, a price per branch, «على الموقع», «الحالة». */
    protected function listExportColumns(): array
    {
        [$name] = $this->listColumns();

        return [
            $name,
            Column::make('name_en', 'الاسم بالإنجليزية')->exportOnly(),
            ...$this->priceColumns(),
            $this->websiteColumn(),
            $this->statusColumn(),
        ];
    }

    protected function listSearchColumns(): array
    {
        return ['services.name', 'services.name_en'];
    }

    protected function listFilters(): array
    {
        return [$this->statusFilter(), $this->websiteFilter()];
    }

    protected function listDefaultSort(): array
    {
        return ['name', 'asc'];
    }

    /** With no service at all, the empty state shows even under the default «نشط» filter. */
    public function listView(): array
    {
        $view = $this->baseListView();
        if ($view['total'] === 0 && ! Service::query()->exists()) {
            $view['narrowed'] = false;
        }

        return $view;
    }

    public function render()
    {
        return view('livewire.catalogue.services')
            ->layout('components.layouts.app', ['title' => 'الخدمات', 'screen' => 'CAT-01']);
    }
}
