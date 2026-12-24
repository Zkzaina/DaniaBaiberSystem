<?php

namespace App\Livewire\Catalogue\Concerns;

use App\Models\Branch;
use App\Models\Media;
use App\Support\Audit;
use App\Support\BranchPrices;
use App\Support\Lists\Column;
use App\Support\Lists\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * The parts every catalogue list shares (CAT-01, CAT-03, CAT-05, INV-01, INV-03; prototype «shared catalogue
 * list»): the thumbnail, one price column per active branch, «على الموقع», «الحالة» (نشط/معطّل, «نشط» by default),
 * W-802, and the row «⋮» «تعطيل» (C-504), «تفعيل» and «حذف» (E-651 or E-501 first, then C-002).
 * The page gives catalogueModel() and uses WithList.
 */
trait WithCatalogueList
{
    /** @return class-string<Model> */
    abstract protected function catalogueModel(): string;

    public function mountWithCatalogueList(): void
    {
        // the status filter starts at «نشط», unless the screen kept other filters this session
        if (! session()->has($this->listSessionKey())) {
            $this->filters = ['st' => ['on']];
            $this->rememberList();
        }
    }

    /** The rows with their thumbnail (first photo) and a price_{branch} column per active branch. */
    protected function catalogueQuery(): Builder
    {
        $class = $this->catalogueModel();
        $model = new $class;
        $table = $model->getTable();
        $q = $class::query()->select("$table.*")
            ->selectSub(Media::query()->select('id')->where('owner_type', $model->getMorphClass())->whereColumn('owner_id', "$table.id")
                ->where('collection', 'photos')->orderBy('sort')->orderBy('id')->limit(1), 'thumb_id');
        foreach ($this->priceBranches() as $b) {
            $q->selectSub(DB::table('price_entries')->select('price_fils')->where('priceable_type', $model->getMorphClass())
                ->whereColumn('priceable_id', "$table.id")->where('branch_id', $b->id)->limit(1), 'price_'.$b->id);
        }

        return $q;
    }

    /** The active branches, one price column each (CAT-01). */
    public function priceBranches()
    {
        return once(fn () => Branch::query()->where('is_active', true)->orderBy('sort')->orderBy('id')->get());
    }

    /** @return list<Column> */
    protected function priceColumns(string $prefix = 'سعر '): array
    {
        return $this->priceBranches()->map(fn (Branch $b) => Column::make('price_'.$b->id, $prefix.$b->name)->money()->sortable())->all();
    }

    protected function websiteColumn(): Column
    {
        return Column::make('show_on_website', 'على الموقع')->value(fn ($r) => $r->show_on_website ? 'نعم' : 'لا');
    }

    protected function statusColumn(): Column
    {
        return Column::make('is_active', 'الحالة')->value(fn ($r) => $r->is_active ? 'نشط' : 'معطّل');
    }

    protected function statusFilter(): Filter
    {
        $table = (new ($this->catalogueModel()))->getTable();

        return Filter::multi('st', 'الحالة', ['on' => 'نشط', 'off' => 'معطّل'])
            ->using(fn (Builder $q, array $v) => count($v) === 1 ? $q->where("$table.is_active", reset($v) === 'on') : null);
    }

    protected function websiteFilter(string $label = 'على الموقع'): Filter
    {
        $table = (new ($this->catalogueModel()))->getTable();

        return Filter::one('web', $label, ['y' => 'نعم', 'n' => 'لا'])
            ->using(fn (Builder $q, array $v) => $q->where("$table.show_on_website", reset($v) === 'y'));
    }

    public function priceWarning(): ?string
    {
        return BranchPrices::warning();
    }

    public function thumbUrl(?int $mediaId): ?string
    {
        return $mediaId ? route('media.show', $mediaId) : null;
    }

    private function findRow(int $id): ?Model
    {
        $row = $this->catalogueModel()::find($id);
        if (! $row) {
            $this->toast(msg('E-904'), 'e');
        }

        return $row;
    }

    /** «⋮» → «تعطيل» (after C-504, asked in the page) or «تفعيل»: S-352/S-353 and a line «تعطيل»/«تفعيل». */
    public function setActive(int $id, bool $active): void
    {
        $row = $this->findRow($id);
        if (! $row || $row->is_active === $active) {
            return;
        }

        try {
            // a direct update: the line is «تعطيل» or «تفعيل», not a «تعديل» of the field
            $row->newQuery()->whereKey($row->id)->update(['is_active' => $active, 'version' => DB::raw('version + 1'), 'updated_at' => now()]);
            Audit::log($active ? 'activate' : 'disable', $row, [Audit::row('الحالة', $active ? 'معطّل' : 'نشط', $active ? 'نشط' : 'معطّل')]);
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }

        $this->toast($this->activeMessage($active, $row));
    }

    /** The message after «تعطيل» or «تفعيل»: S-352/S-353 in the catalogue; the stock lists say S-504. */
    protected function activeMessage(bool $active, Model $row): string
    {
        return msg($active ? 'S-353' : 'S-352', ['الاسم' => $row->name]);
    }

    /** E-651 in the catalogue (bookings or packages); the stock lists say E-501. */
    protected function usedMessage(): string
    {
        return msg('E-651');
    }

    /** «⋮» → «حذف», before C-002: E-651 (or E-501) when it is used (A-81), as the prototype. */
    public function canDelete(int $id): bool
    {
        $row = $this->findRow($id);
        if ($row && $row->isUsed()) {
            $this->toast($this->usedMessage(), 'e');

            return false;
        }

        return (bool) $row;
    }

    /** «⋮» → «حذف» after C-002: to the recycle bin (S-002); the Audited trait writes «حذف». */
    public function delete(int $id): void
    {
        if (! $this->canDelete($id)) {
            return;
        }

        try {
            $this->catalogueModel()::find($id)?->delete();
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }

        $this->toast(msg('S-002'));
    }
}
