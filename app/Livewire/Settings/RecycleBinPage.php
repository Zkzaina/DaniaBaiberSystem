<?php

namespace App\Livewire\Settings;

use App\Livewire\Concerns\WithList;
use App\Models\TrashEntry;
use App\Models\User;
use App\Support\AmmanTime;
use App\Support\AuditHistory;
use App\Support\Lists\Column;
use App\Support\Lists\Filter;
use App\Support\RecycleBin;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Throwable;

/**
 * SET-09 · سلة المحذوفات (US-016), for SA and AD only (BR-006), also on Livewire's own requests.
 * Newest delete first; filters type, period and who deleted; search on the name or number; CMP-03 paging.
 * The only action is «استعادة» (C-808 in the page, then S-808 or E-813). No permanent delete, no bulk action,
 * no export, no expiry (A-92).
 */
class RecycleBinPage extends Component
{
    use WithList;

    public function boot(): void
    {
        abort_unless(Gate::allows(AuditHistory::GATE), 403);
    }

    protected function listName(): string
    {
        return 'سلة المحذوفات';
    }

    protected function listQuery(): Builder
    {
        return TrashEntry::query()->with('deleter');
    }

    protected function listColumns(): array
    {
        return [
            Column::make('kind', 'النوع')->value(fn (TrashEntry $e) => $e->kindLabel()),
            Column::make('label', 'الاسم أو الرقم')->value(fn (TrashEntry $e) => $e->displayName()),
            Column::make('by', 'حذفه')->value(fn (TrashEntry $e) => $e->deleter?->name ?? '—'),
            Column::make('at', 'وقت الحذف')->sortable('deleted_at')->value(fn (TrashEntry $e) => AmmanTime::dateTime($e->deleted_at)),
        ];
    }

    protected function listSearchColumns(): array
    {
        return ['label', 'number'];
    }

    protected function listDefaultSort(): array
    {
        return ['at', 'desc'];
    }

    protected function canExport(): bool
    {
        return false;
    }

    protected function listFilters(): array
    {
        $deleters = User::query()->whereIn('id', TrashEntry::query()->whereNotNull('deleted_by')->select('deleted_by'))
            ->orderBy('name')->pluck('name', 'id')->all();

        return [
            Filter::multi('kind', 'النوع', RecycleBin::kinds()),
            Filter::period('deleted_at', 'الفترة'),
            Filter::multi('deleted_by', 'من حذف', $deleters),
        ];
    }

    /** #2 «استعادة», after C-808. E-813 when a record in use already has the same name or number. */
    public function restore(string $key): void
    {
        [$source, $id] = array_pad(explode(':', $key, 2), 2, '');
        $record = isset(RecycleBin::SOURCES[$source]) && ctype_digit($id) ? RecycleBin::find($source, (int) $id) : null;
        if (! $record) {
            $this->toast(msg('E-904'), 'e', true);

            return;
        }

        $name = RecycleBin::name($source, $record);
        if (($value = RecycleBin::clash($source, $record)) !== null) {
            $this->toast(msg('E-813', ['القيمة' => $value]), 'e', true);

            return;
        }

        try {
            DB::transaction(fn () => RecycleBin::restore($source, $record));
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }

        unset($this->listTotal, $this->listRows, $this->listCards);
        $this->toast(msg('S-808', ['الاسم' => $name]));
    }

    public function render()
    {
        return view('livewire.settings.recycle-bin')
            ->layout('components.layouts.app', ['title' => 'سلة المحذوفات', 'screen' => 'SET-09']);
    }
}
