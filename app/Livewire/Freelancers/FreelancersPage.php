<?php

namespace App\Livewire\Freelancers;

use App\Enums\PayableStatus;
use App\Enums\Role;
use App\Livewire\Concerns\WithList;
use App\Livewire\Freelancers\Concerns\ManagesFreelancers;
use App\Models\Freelancer;
use App\Models\FreelancerRole;
use App\Models\Payable;
use App\Support\Lists\Column;
use App\Support\Lists\Filter;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * FRL-01 · الفري لانسرز (US-021): search by name and number, filters (role, status «نشط» by default, «له مستحقات»),
 * sort, pages, export (CMP-02, 03, 11), and the row «⋮»: «تعديل», «اتصال», «واتساب», «تعطيل»/«تفعيل», «حذف».
 * SA, AD and EM; WH never (FRL-01). A row opens FRL-03 (US-022), whose header card has the same «تعطيل» and «حذف»
 * (ManagesFreelancers). The dues read payables (US-066).
 */
class FreelancersPage extends Component
{
    use ManagesFreelancers;
    use WithList { listView as baseListView; }

    /** Every request, Livewire's included: never for WH. */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    public function mount(): void
    {
        // the status filter starts at «نشط» (FRL-01), unless the screen kept other filters this session
        if (! session()->has($this->listSessionKey())) {
            $this->filters = ['st' => ['1']];
            $this->rememberList();
        }
    }

    protected function listName(): string
    {
        return 'الفري لانسرز';
    }

    /** Each row with its roles, what is still owed to it and what was paid (payables of type freelancer). */
    protected function listQuery(): Builder
    {
        $owed = fn (string $expr, ?PayableStatus $status) => Payable::query()
            ->selectRaw("coalesce(sum({$expr}), 0)")
            ->whereColumn('payables.freelancer_id', 'freelancers.id')
            ->when($status, fn ($q) => $q->where('status', $status->value));

        return Freelancer::query()->with('roles')
            ->select('freelancers.*')
            ->withAssignmentCounts()
            ->selectSub($owed('amount_fils - paid_fils', PayableStatus::Due), 'unpaid_fils')
            ->selectSub($owed('paid_fils', null), 'paid_fils');
    }

    protected function listColumns(): array
    {
        return [
            Column::make('name', 'الاسم')->sortable('freelancers.name'),
            Column::make('whatsapp', 'رقم واتساب')->value(fn ($f) => Phone::format($f->whatsapp)),
            Column::make('roles', 'الأدوار')->value(fn ($f) => $f->roles->pluck('name')->implode('، ')),
            Column::make('is_active', 'الحالة')->value(fn ($f) => $f->is_active ? 'نشط' : 'غير نشط'),
            Column::make('month_count', 'تعيينات هذا الشهر')->number()->sortable(),
            Column::make('unpaid_fils', 'المستحق غير المدفوع')->money()->sortable(),
        ];
    }

    /** CMP-11 «الفري لانسرز» adds the usual fees, the notes and the total paid (FRL-01), in the prototype's order. */
    protected function listExportColumns(): array
    {
        [$name, $wa, $roles, $status, $month, $unpaid] = $this->listColumns();

        return [
            $name, $wa, $roles,
            Column::make('fees', 'الأجور المعتادة')->exportOnly()->value(fn ($f) => $f->roles
                ->map(fn ($r) => $r->name.' '.($r->pivot->usual_fee_fils === null ? '—' : money((int) $r->pivot->usual_fee_fils)))->implode('، ')),
            $status, $month, $unpaid,
            Column::make('paid_fils', 'إجمالي المدفوع')->money()->exportOnly(),
            Column::make('notes', 'الملاحظات')->exportOnly(),
        ];
    }

    protected function listSearchColumns(): array
    {
        return ['freelancers.name', 'freelancers.whatsapp'];
    }

    protected function listFilters(): array
    {
        return [
            Filter::multi('role', 'الدور', FreelancerRole::choices()->pluck('name', 'id')->all())
                ->using(fn (Builder $q, array $v) => $q->whereHas('roles', fn ($r) => $r->whereIn('freelancer_roles.id', array_map('intval', $v)))),
            Filter::one('st', 'الحالة', ['1' => 'نشط', '0' => 'غير نشط'])
                ->using(fn (Builder $q, array $v) => $q->where('freelancers.is_active', reset($v) === '1')),
            Filter::flag('dues', 'له مستحقات', fn (Builder $q) => $q->whereExists(fn ($s) => $s->select(DB::raw(1))->from('payables')
                ->whereColumn('payables.freelancer_id', 'freelancers.id')->whereNull('payables.deleted_at')
                ->where('payables.status', PayableStatus::Due->value)->whereColumn('payables.amount_fils', '>', 'payables.paid_fils'))),
        ];
    }

    /** With no freelancer at all, the empty state shows even under the default «نشط» filter (FRL-01 «فارغ»). */
    public function listView(): array
    {
        $view = $this->baseListView();
        if ($view['total'] === 0 && ! Freelancer::query()->exists()) {
            $view['narrowed'] = false;
        }

        return $view;
    }

    protected function listDefaultSort(): array
    {
        return ['name', 'asc'];
    }

    /** «⋮» → «حذف» (after C-002): to the trash, and the list stays. */
    public function delete(int $id): void
    {
        if ($this->deleteFreelancer($id)) {
            $this->toast(msg('S-002'));
        }
    }

    /** FRL-02 saved: the list shows the change. */
    #[On('freelancer-saved')]
    public function refreshList(): void {}

    public function render()
    {
        return view('livewire.freelancers.freelancers')
            ->layout('components.layouts.app', ['title' => 'الفري لانسرز', 'screen' => 'FRL-01']);
    }
}
