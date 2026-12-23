<?php

namespace App\Livewire\Settings;

use App\Enums\Role;
use App\Livewire\Concerns\WithList;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\AmmanTime;
use App\Support\AuditHistory;
use App\Support\AuditTrail;
use App\Support\Lists\Column;
use App\Support\Lists\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * SET-10 · سجل التدقيق (US-017): read-only, for SA and AD (BR-006). Newest first, today by default; filters
 * user, action and record type; search on the reference; a row opens its details; «تصدير» (CMP-11) is the
 * only thing this screen writes to the log. Nothing here changes or deletes a line (and MySQL refuses it).
 */
class AuditLogPage extends Component
{
    use WithList { applyFilters as applyListFilters; }

    /** The line whose details panel is open. */
    #[Locked]
    public ?int $lineId = null;

    /** Every request, including Livewire's and «تصدير»: SA and AD only (BR-006, NFR-08). */
    public function boot(): void
    {
        abort_unless(Gate::allows(AuditHistory::GATE), 403);
    }

    /** «الفترة» starts as today (SET-10), unless the screen was already used in this session (A-21). */
    public function mount(): void
    {
        if (! session()->has($this->listSessionKey())) {
            $today = now()->format('Y-m-d');
            $this->filters = ['created_at' => ['from' => $today, 'to' => $today]];
            $this->rememberList();
        }
    }

    protected function listName(): string
    {
        return 'سجل التدقيق';
    }

    protected function listQuery(): Builder
    {
        return AuditLog::query()->with('user')->select('audit_logs.*')->selectRaw(AuditTrail::refSql().' as ref_label');
    }

    protected function listColumns(): array
    {
        return [
            Column::make('at', 'الوقت')->sortable('created_at')->value(fn (AuditLog $l) => AmmanTime::dateTime($l->created_at)),
            Column::make('user', 'المستخدم')->value(fn (AuditLog $l) => AuditHistory::actor($l)),
            Column::make('action', 'الإجراء')->value(fn (AuditLog $l) => AuditHistory::action($l->action)),
            Column::make('type', 'نوع السجل')->value(fn (AuditLog $l) => AuditTrail::typeLabel($l->entity_type)),
            Column::make('ref', 'المرجع')->value(fn (AuditLog $l) => $l->ref_label),
            Column::make('summary', 'ملخص التغيير')->value(fn (AuditLog $l) => implode('، ', AuditTrail::summary($l))),
        ];
    }

    /** Search on «المرجع» only (SET-10). */
    protected function listSearchColumns(): array
    {
        return [AuditTrail::refSql()];
    }

    protected function listDefaultSort(): array
    {
        return ['at', 'desc'];
    }

    protected function listFilters(): array
    {
        $users = User::query()->orderBy('name')->get()
            ->mapWithKeys(fn (User $u) => [$u->id => $u->role === Role::SA ? __('audit.actors.sa').' · '.$u->name : $u->name])->all();
        $types = array_map(fn (array $t) => $t[0], AuditTrail::types());

        return [
            Filter::period('created_at', 'الفترة'),
            Filter::multi('user_id', 'المستخدم', $users),
            Filter::multi('action', 'الإجراء', __('audit.actions')),
            Filter::multi('entity_type', 'نوع السجل', $types),
        ];
    }

    /** «تطبيق»: a period longer than a year shows E-760 (SET-10 #1); the rest as every list (E-005, E-016). */
    public function applyFilters(): void
    {
        $from = AmmanTime::parseDate($this->draft['created_at']['from'] ?? '');
        $to = AmmanTime::parseDate($this->draft['created_at']['to'] ?? '');
        if ($from && $to && $to->gt($from->addYear())) {
            $this->dispatch('dania-invalid');

            throw ValidationException::withMessages(['draft.created_at.to' => msg('E-760')]);
        }

        $this->applyListFilters();
    }

    /* ---------- #2 a row: the details panel, #5 «×» ---------- */

    public function openLine(int $id): void
    {
        if (! AuditLog::whereKey($id)->exists()) {
            $this->toast(msg('E-904'), 'e');

            return;
        }
        $this->lineId = $id;
    }

    public function closeLine(): void
    {
        $this->lineId = null;
    }

    #[Computed]
    public function line(): ?AuditLog
    {
        return $this->lineId ? $this->listQuery()->whereKey($this->lineId)->first() : null;
    }

    /* ---------- #3 the reference: opens the record's screen ---------- */

    public function openRef(int $id): void
    {
        $line = AuditLog::find($id);
        $url = $line ? AuditTrail::url($line) : null;
        if (! $url) {
            $this->toast(msg('E-904'), 'e');

            return;
        }

        $this->redirect($url);
    }

    public function render()
    {
        return view('livewire.settings.audit-log')
            ->layout('components.layouts.app', ['title' => 'سجل التدقيق', 'screen' => 'SET-10']);
    }
}
