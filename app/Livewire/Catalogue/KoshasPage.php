<?php

namespace App\Livewire\Catalogue;

use App\Enums\Role;
use App\Livewire\Catalogue\Concerns\WithCatalogueList;
use App\Livewire\Concerns\WithList;
use App\Models\Kosha;
use App\Models\StockLocation;
use App\Support\Lists\Column;
use App\Support\Lists\Filter;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

/**
 * CAT-03 · الكوشات (US-024): SA, AD and EM; WH never. As CAT-01, with «الموقع» and «مجموعات الخيارات» (their
 * number). Search in the Arabic and English names; filters «الحالة» («نشط» by default), «الموقع» and «على الموقع»;
 * sort by name, number of groups or a branch price; export «الكوشات» (CMP-11). A row and «⋮» «تعديل» open CAT-04;
 * «نسخ» opens an unsaved copy with the groups and options.
 */
class KoshasPage extends Component
{
    use WithCatalogueList, WithList { listView as baseListView; }

    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    protected function catalogueModel(): string
    {
        return Kosha::class;
    }

    protected function listName(): string
    {
        return 'الكوشات';
    }

    protected function listQuery(): Builder
    {
        return $this->catalogueQuery()->with(['location', 'groups.values'])->withCount('groups');
    }

    protected function listColumns(): array
    {
        return [
            Column::make('name', 'الاسم')->sortable('koshas.name'),
            Column::make('location', 'الموقع')->value(fn ($k) => $k->location?->name),
            Column::make('groups_count', 'مجموعات الخيارات')->number()->sortable('groups_count'),
            ...$this->priceColumns(),
            $this->websiteColumn(),
            $this->statusColumn(),
        ];
    }

    /** The prototype's export: name, English name, location, each group with its options, prices, website, status. */
    protected function listExportColumns(): array
    {
        [$name, $location] = $this->listColumns();

        return [
            $name,
            Column::make('name_en', 'الاسم بالإنجليزية')->exportOnly(),
            $location,
            Column::make('groups', 'مجموعات الخيارات')->exportOnly()
                ->value(fn ($k) => $k->groups->map(fn ($g) => $g->name.': '.$g->values->pluck('value')->implode('، '))->implode(' | ')),
            ...$this->priceColumns(),
            $this->websiteColumn(),
            $this->statusColumn(),
        ];
    }

    protected function listSearchColumns(): array
    {
        return ['koshas.name', 'koshas.name_en'];
    }

    protected function listFilters(): array
    {
        return [
            $this->statusFilter(),
            Filter::multi('loc', 'الموقع', StockLocation::choices())
                ->using(fn (Builder $q, array $v) => $q->whereIn('koshas.location_id', $v)),
            $this->websiteFilter(),
        ];
    }

    protected function listDefaultSort(): array
    {
        return ['name', 'asc'];
    }

    /** With no kosha at all, the empty state shows even under the default «نشط» filter. */
    public function listView(): array
    {
        $view = $this->baseListView();
        if ($view['total'] === 0 && ! Kosha::query()->exists()) {
            $view['narrowed'] = false;
        }

        return $view;
    }

    public function render()
    {
        return view('livewire.catalogue.koshas')
            ->layout('components.layouts.app', ['title' => 'الكوشات', 'screen' => 'CAT-03']);
    }
}
