<?php

namespace App\Livewire\Warehouse;

use App\Enums\Role;
use App\Enums\WarehouseTaskStatus;
use App\Livewire\Concerns\WithList;
use App\Models\WarehouseTask;
use App\Support\AmmanTime;
use App\Support\WarehouseTasks;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * WH-01 · مهامي (US-055): the warehouse keeper's home page, which SA also opens for support; AD and EM follow the tasks
 * in INV-06. Three tabs and one large card per task, which opens WH-02 or WH-03; no search, filter, sort or export.
 * A card shows the task number, the type, the date and time, the number of items, the status and the tags only (A-75).
 * The query reads those columns and nothing of the booking, so no customer, booking number, venue or price can be in
 * what the server sends (BR-004). It writes nothing: no audit line, no message.
 */
class MyTasksPage extends Component
{
    use WithList;

    public const ROLES = [Role::SA, Role::WH];

    public const TABS = ['today' => 'اليوم', 'next' => 'القادمة', 'done' => 'المنجزة'];

    public const NOTHING = [
        'today' => 'لا توجد مهام اليوم.',
        'next' => 'لا توجد مهام قادمة.',
        'done' => 'لا توجد مهام منجزة في آخر 30 يوماً.',
    ];

    /** «المنجزة» goes back this many days. */
    private const DONE_DAYS = 30;

    private const SESSION = 'wh01';

    #[Locked]
    public string $tab = 'today';

    /** Every request, Livewire's included (NFR-08). */
    public function boot(): void
    {
        abort_unless(in_array(auth()->user()?->role, self::ROLES, true), 403);
    }

    /** The tab he left is open again when he comes back from a task, as the prototype; a new day starts on «اليوم». */
    public function mount(): void
    {
        $kept = (array) session(self::SESSION);
        if (($kept['day'] ?? null) === self::today()->toDateString()) {
            $this->tab = $kept['tab'];
        }
    }

    public function show(string $tab): void
    {
        if (isset(self::TABS[$tab])) {
            $this->tab = $tab;
            session()->put(self::SESSION, ['tab' => $tab, 'day' => self::today()->toDateString()]);
            $this->restartList();
        }
    }

    /** #4: pulling the page down on a phone, «تحديث» on a computer. Drawing the page again reads the tasks again. */
    public function refresh(): void
    {
        $this->toast(msg('REFRESHED'));
    }

    private static function today(): CarbonImmutable
    {
        return CarbonImmutable::now(AmmanTime::ZONE)->startOfDay();
    }

    /** The tasks of a tab. A cancelled task is in none: it opens from its N-18 only (review change). */
    private function tasks(string $tab): Builder
    {
        $tomorrow = self::today()->addDay();
        $tasks = WarehouseTask::query();

        return match ($tab) {
            // due today or late: every open task due before tomorrow
            'today' => WarehouseTasks::open($tasks)->where('warehouse_tasks.due_at', '<', $tomorrow),
            // the later ones, and the held ones whatever their date
            'next' => $tasks->where(fn (Builder $any) => $any
                ->where('warehouse_tasks.status', WarehouseTaskStatus::Suspended)
                ->orWhere(fn (Builder $later) => WarehouseTasks::open($later)
                    ->where(fn (Builder $due) => $due->where('warehouse_tasks.due_at', '>=', $tomorrow)->orWhereNull('warehouse_tasks.due_at')))),
            'done' => $tasks->whereIn('warehouse_tasks.status', [WarehouseTaskStatus::Ready, WarehouseTaskStatus::Returned])
                ->where('warehouse_tasks.confirmed_at', '>=', self::today()->subDays(self::DONE_DAYS)),
        };
    }

    /** @return array<string, int> the number beside each tab */
    #[Computed]
    public function counts(): array
    {
        return collect(self::TABS)->map(fn (string $label, string $tab) => $this->tasks($tab)->count())->all();
    }

    /* ---------- the list (CMP-03) ---------- */

    protected function listName(): string
    {
        return 'مهامي';
    }

    /** Cards only: there is no table, so no columns. */
    protected function listColumns(): array
    {
        return [];
    }

    protected function listQuery(): Builder
    {
        return $this->tasks($this->tab)
            ->select(['warehouse_tasks.id', 'warehouse_tasks.number', 'warehouse_tasks.type', 'warehouse_tasks.due_at', 'warehouse_tasks.status', 'warehouse_tasks.is_modified'])
            ->withCount('items');
    }

    /** By due date, the late ones first and «بلا موعد» last, as the prototype; «المنجزة» by confirmation, newest first. */
    protected function filteredListQuery(): Builder
    {
        $tasks = $this->listQuery();

        return match ($this->tab) {
            'done' => $tasks->orderByDesc('warehouse_tasks.confirmed_at')->orderByDesc('warehouse_tasks.id'),
            'next' => $tasks->orderByRaw('warehouse_tasks.due_at IS NULL')->orderBy('warehouse_tasks.due_at')->orderBy('warehouse_tasks.id'),
            default => WarehouseTasks::lateFirst($tasks)->orderBy('warehouse_tasks.due_at')->orderBy('warehouse_tasks.id'),
        };
    }

    #[Computed]
    public function listTotal(): int
    {
        return $this->counts[$this->tab];
    }

    /** WH-01 has no «تصدير» (FSD), so the server refuses one too. */
    protected function canExport(): bool
    {
        return false;
    }

    public function render()
    {
        return view('livewire.warehouse.my-tasks')
            ->layout('components.layouts.app', ['title' => 'مهامي', 'screen' => 'WH-01']);
    }
}
