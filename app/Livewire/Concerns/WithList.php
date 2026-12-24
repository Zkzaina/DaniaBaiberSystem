<?php

namespace App\Livewire\Concerns;

use App\Rules\DateField;
use App\Support\AmmanTime;
use App\Support\ArabicSearch;
use App\Support\Audit;
use App\Support\Lists\Column;
use App\Support\Lists\Filter;
use App\Support\Xlsx;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\WithPagination;

/**
 * A list screen (FSD CMP-02 search and filters, CMP-03 paging, CMP-11 export), as the prototype's lists.
 *
 * The screen gives its query, its columns (only those the user's role may see) and its filters:
 *
 *     use WithList;
 *     protected function listName(): string { return 'العملاء'; }
 *     protected function listQuery(): Builder { return Customer::query(); }
 *     protected function listColumns(): array { return [Column::make('name', 'الاسم')->sortable(), ...]; }
 *     protected function listSearchColumns(): array { return ['name', 'phone']; }
 *     protected function listFilters(): array { return [Filter::multi('src', 'المصدر', [...]), ...]; }
 *
 * and its view wraps its table (computer) and cards (phone) in <x-list>:
 *
 *     <x-list :list="$this->listView()" placeholder="الاسم أو الرقم">
 *         <table class="tbl btbl"> … @foreach ($this->listRows as $row) … </table>   (only-desk)
 *         <div class="only-mob"> @foreach ($this->listCards as $row) … </div>
 *     </x-list>
 *
 * Search, filters, sort and rows per page stay for the screen during the session (A-21).
 */
trait WithList
{
    use WithFormFeedback, WithPagination;

    public const PAGE_SIZES = [25, 50, 100];

    public const EXPORT_LIMIT = 10000;

    public string $search = '';

    /** Filters applied: changed only through the panel and the chips. */
    #[Locked]
    public array $filters = [];

    /** What the «فلترة» panel shows before «تطبيق». */
    public array $draft = [];

    #[Locked]
    public bool $filtersOpen = false;

    #[Locked]
    public ?string $sort = null;

    #[Locked]
    public string $dir = 'desc';

    public int $perPage = 25;

    /** Cards shown on a phone: 25, then 25 more with each «تحميل المزيد». */
    #[Locked]
    public int $shown = 25;

    /** The list's name: Excel file name, sheet name and audit line. */
    abstract protected function listName(): string;

    abstract protected function listQuery(): Builder;

    /** @return list<Column> */
    abstract protected function listColumns(): array;

    /** @return list<string> database columns the search box looks in */
    protected function listSearchColumns(): array
    {
        return [];
    }

    /** @return list<Filter> */
    protected function listFilters(): array
    {
        return [];
    }

    /** @return array{0: string, 1: 'asc'|'desc'} */
    protected function listDefaultSort(): array
    {
        return [$this->listQuery()->getModel()->getKeyName(), 'desc'];
    }

    /** The list's columns plus any export-only ones. Override to add more. */
    protected function listExportColumns(): array
    {
        return $this->listColumns();
    }

    /** At most 10,000 rows in one file (CMP-11, E-020). */
    protected function exportLimit(): int
    {
        return self::EXPORT_LIMIT;
    }

    /** False for short lists the FSD shows whole, without pages or «تحميل المزيد» (e.g. SET-01). */
    protected function listPaged(): bool
    {
        return true;
    }

    /** Whether this user may export this list; checked on the server (NFR-08). */
    protected function canExport(): bool
    {
        return true;
    }

    /* ---------- state kept for the session (A-21) ---------- */

    public function mountWithList(): void
    {
        $saved = session($this->listSessionKey(), []);
        $this->search = (string) ($saved['search'] ?? '');
        $this->filters = (array) ($saved['filters'] ?? []);
        $this->sort = $saved['sort'] ?? null;
        $this->dir = ($saved['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
        $perPage = (int) ($saved['perPage'] ?? 25);
        $this->perPage = in_array($perPage, self::PAGE_SIZES, true) ? $perPage : 25;
    }

    protected function listSessionKey(): string
    {
        return 'lists.'.static::class;
    }

    protected function rememberList(): void
    {
        session()->put($this->listSessionKey(), [
            'search' => $this->search, 'filters' => $this->filters,
            'sort' => $this->sort, 'dir' => $this->dir, 'perPage' => $this->perPage,
        ]);
    }

    protected function restartList(): void
    {
        $this->resetPage();
        $this->shown = 25;
        $this->rememberList();
    }

    /* ---------- actions ---------- */

    public function updatedSearch(): void
    {
        $this->restartList();
    }

    public function updatedPerPage(): void
    {
        $this->perPage = in_array((int) $this->perPage, self::PAGE_SIZES, true) ? (int) $this->perPage : 25;
        $this->restartList();
    }

    public function clearSearch(): void
    {
        $this->search = '';
        $this->restartList();
    }

    /** Header click: sort by that column; a second click turns the order around. */
    public function sortBy(string $key): void
    {
        if (! isset($this->sortableColumns()[$key])) {
            return;
        }

        [$current, $dir] = $this->currentSort();
        $this->dir = $current === $key && $dir === 'desc' ? 'asc' : 'desc';
        $this->sort = $key;
        $this->restartList();
    }

    public function loadMore(): void
    {
        $this->shown += 25;
    }

    public function openFilters(): void
    {
        $this->resetValidation();
        $this->draft = [];
        foreach ($this->listFilters() as $f) {
            $v = $this->filters[$f->key] ?? null;
            $this->draft[$f->key] = match ($f->type) {
                'multi' => array_values((array) ($v ?? [])),
                'one' => (string) (((array) $v)[0] ?? ''),
                'period' => ['from' => $this->ymdToDmy($v['from'] ?? ''), 'to' => $this->ymdToDmy($v['to'] ?? '')],
                'flag' => (bool) $v,
                default => (string) ($v ?? ''),
            };
        }
        $this->filtersOpen = true;
    }

    public function closeFilters(): void
    {
        $this->filtersOpen = false;
    }

    /** «تطبيق»: dates are checked (E-005, E-016) before the filters change. */
    public function applyFilters(): void
    {
        $rules = [];
        foreach ($this->listFilters() as $f) {
            if ($f->type === 'period') {
                $rules["draft.{$f->key}.from"] = ['nullable', new DateField];
                $rules["draft.{$f->key}.to"] = ['nullable', new DateField];
            }
        }
        if ($rules) {
            $this->validateForm($rules);
        }

        $applied = [];
        foreach ($this->listFilters() as $f) {
            $v = $this->draft[$f->key] ?? null;
            if ($f->type === 'period') {
                $from = AmmanTime::parseDate($v['from'] ?? '');
                $to = AmmanTime::parseDate($v['to'] ?? '');
                if ($from && $to && $to->lt($from)) {
                    $this->dispatch('dania-invalid');
                    throw ValidationException::withMessages(["draft.{$f->key}.to" => msg('E-016')]);
                }
                $v = ['from' => $from?->format('Y-m-d') ?? '', 'to' => $to?->format('Y-m-d') ?? ''];
            } elseif ($f->type === 'one') {
                $v = ($v ?? '') === '' ? [] : [(string) $v];
            } elseif ($f->type === 'text') {
                $v = trim((string) $v);
            }
            $v = $this->cleanFilterValue($f, $v);
            if ($f->isActive($v)) {
                $applied[$f->key] = $v;
            }
        }

        $this->filters = $applied;
        $this->filtersOpen = false;
        $this->restartList();
    }

    /** «مسح الكل» in the panel, and «مسح البحث والفلاتر» when nothing matches. */
    public function clearFilters(): void
    {
        $this->filters = [];
        $this->draft = [];
        $this->filtersOpen = false;
        $this->restartList();
    }

    public function clearSearchAndFilters(): void
    {
        $this->search = '';
        $this->clearFilters();
    }

    /** «×» on a chip: one choice of a filter, or the whole filter. */
    public function removeFilter(string $key, ?string $value = null): void
    {
        if ($value !== null && is_array($this->filters[$key] ?? null) && array_is_list($this->filters[$key])) {
            $this->filters[$key] = array_values(array_filter($this->filters[$key], fn ($v) => (string) $v !== $value));
            if ($this->filters[$key] === []) {
                unset($this->filters[$key]);
            }
        } else {
            unset($this->filters[$key]);
        }
        $this->restartList();
    }

    /** «تصدير» (CMP-11): every matching row of all pages, as an xlsx file. */
    public function export()
    {
        abort_unless($this->canExport(), 403);

        $query = $this->filteredListQuery();
        $count = (clone $query)->toBase()->getCountForPagination();

        if ($count === 0) {
            $this->toast(msg('E-019'), 'e');

            return null;
        }
        if ($count > $this->exportLimit()) {
            $this->toast(msg('E-020'), 'e');

            return null;
        }

        $name = $this->listName();
        $file = $name.'_'.CarbonImmutable::now(AmmanTime::ZONE)->format('Y-m-d').'.xlsx';
        $path = tempnam(sys_get_temp_dir(), 'dania-xlsx');
        Xlsx::write($path, $name, $this->listExportColumns(), $this->listExportRows($query));

        Audit::log(Audit::EXPORT, null, [
            'list' => $name,
            'search' => mb_strlen(ArabicSearch::fold($this->search)) >= ArabicSearch::MIN_LENGTH ? $this->search : '',
            'filters' => array_column($this->listChips(), 'text'),
            'rows' => $count,
        ]);
        $this->toast(msg('S-003'));

        return response()->streamDownload(function () use ($path) {
            readfile($path);
            @unlink($path);
        }, $file, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /** The exported rows: every matching row; a screen may add a totals row after them (SUP-01, US-031). */
    protected function listExportRows(Builder $query): iterable
    {
        return $query->lazy(500);
    }

    /* ---------- the query ---------- */

    /** The screen's query with the search, the filters and the order applied. */
    protected function filteredListQuery(): Builder
    {
        $query = ArabicSearch::apply($this->listQuery(), $this->search, $this->listSearchColumns());

        foreach ($this->listFilters() as $f) {
            if (array_key_exists($f->key, $this->filters)) {
                $f->apply($query, $this->cleanFilterValue($f, $this->filters[$f->key]));
            }
        }

        [$key, $dir] = $this->currentSort();
        $column = $this->sortableColumns()[$key] ?? $key;
        $model = $query->getModel();

        return $query->orderBy($column, $dir)->orderBy($model->qualifyColumn($model->getKeyName()), $dir);
    }

    #[Computed]
    public function listTotal(): int
    {
        return (clone $this->filteredListQuery())->toBase()->getCountForPagination();
    }

    /** The rows of the current page (computer). */
    #[Computed]
    public function listRows(): LengthAwarePaginator
    {
        $size = ! $this->listPaged() ? max(1, $this->listTotal)
            : (in_array($this->perPage, self::PAGE_SIZES, true) ? $this->perPage : 25);

        return $this->filteredListQuery()->paginate($size);
    }

    /** The first cards (phone). */
    #[Computed]
    public function listCards(): Collection
    {
        return $this->listPaged()
            ? $this->filteredListQuery()->limit(max(25, $this->shown))->get()
            : $this->filteredListQuery()->get();
    }

    /** @return list<array{key: string, value: ?string, text: string}> */
    public function listChips(): array
    {
        $chips = [];
        foreach ($this->listFilters() as $f) {
            foreach ($f->chips($this->cleanFilterValue($f, $this->filters[$f->key] ?? null)) as [$value, $text]) {
                $chips[] = ['key' => $f->key, 'value' => $value, 'text' => $text];
            }
        }

        return $chips;
    }

    /** Everything <x-list> needs. */
    public function listView(): array
    {
        $total = $this->listTotal;
        $searching = mb_strlen(ArabicSearch::fold($this->search)) >= ArabicSearch::MIN_LENGTH;
        $chips = $this->listChips();

        return [
            'filters' => $this->listFilters(),
            'chips' => $chips,
            'total' => $total,
            'searchable' => $this->listSearchColumns() !== [],
            'narrowed' => $searching || $chips !== [],
            'rows' => $this->listRows,
            'shown' => $this->listPaged() ? $this->shown : $total,
            'paged' => $this->listPaged(),
            'perPage' => $this->perPage,
            'filtersOpen' => $this->filtersOpen,
            'sort' => $this->currentSort(),
        ];
    }

    /* ---------- helpers ---------- */

    /** @return array{0: string, 1: 'asc'|'desc'} */
    protected function currentSort(): array
    {
        if ($this->sort !== null && isset($this->sortableColumns()[$this->sort])) {
            return [$this->sort, $this->dir === 'asc' ? 'asc' : 'desc'];
        }

        return $this->listDefaultSort();
    }

    /** @return array<string, string> column key => database column */
    protected function sortableColumns(): array
    {
        $cols = [];
        foreach ($this->listColumns() as $c) {
            if ($c->sortBy !== null) {
                $cols[$c->key] = $c->sortBy;
            }
        }

        return $cols;
    }

    /** Keeps only choices the filter offers, whatever the browser sends. */
    protected function cleanFilterValue(Filter $f, mixed $v): mixed
    {
        return match ($f->type) {
            'multi', 'one' => array_values(array_filter(array_map('strval', (array) ($v ?? [])),
                fn ($x) => array_key_exists($x, $f->options))),
            'period' => [
                'from' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($v['from'] ?? '')) ? $v['from'] : '',
                'to' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($v['to'] ?? '')) ? $v['to'] : '',
            ],
            'flag' => (bool) $v,
            default => is_scalar($v) ? (string) $v : '',
        };
    }

    private function ymdToDmy(string $ymd): string
    {
        return $ymd === '' ? '' : AmmanTime::date(CarbonImmutable::parse($ymd, AmmanTime::ZONE));
    }
}
