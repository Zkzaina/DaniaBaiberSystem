<?php

namespace App\Livewire\Warehouse;

use App\Enums\Role;
use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Livewire\Bookings\BookingsPage;
use App\Livewire\Concerns\WithList;
use App\Models\WarehouseTask;
use App\Support\AmmanTime;
use App\Support\Lists\Column;
use App\Support\Lists\Filter;
use App\Support\WarehouseTasks;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * INV-06 · مهام المستودع (US-054): the prep and return tasks of every booking, for SA, AD and EM to follow. Read only: the
 * warehouse keeper confirms them from his own screens (WH-02, WH-03), so nothing here changes a task, whatever the role.
 * Search by task or booking number; filters «النوع», «الحالة», «الفترة» and «متأخرة»; a row opens the details panel;
 * «تصدير» (CMP-11). DSH-01 «أغراض مستحقة للإرجاع» opens it with ?late=1.
 */
class TasksPage extends Component
{
    use WithList;

    public const ROLES = [Role::SA, Role::AD, Role::EM];

    /** The task shown in the details panel. */
    #[Locked]
    public ?int $taskId = null;

    /** Every request, «تصدير» included (BR-004, NFR-08). */
    public function boot(): void
    {
        abort_unless(in_array(auth()->user()?->role, self::ROLES, true), 403);
    }

    public function mount(): void
    {
        if (request()->boolean('late')) {
            $this->search = '';
            $this->filters = ['late' => true];
            $this->rememberList();
        }
    }

    protected function listName(): string
    {
        return 'مهام المستودع';
    }

    protected function listQuery(): Builder
    {
        return WarehouseTask::query()
            ->join('bookings', 'bookings.id', '=', 'warehouse_tasks.booking_id')
            ->select('warehouse_tasks.*')
            ->selectRaw("COALESCE(warehouse_tasks.due_at, '9999-12-31') AS due_sort")   // «بلا موعد» after every date, as the prototype
            ->with(['booking:id,number,type,event_type_id,customer_id', 'booking.eventType:id,name', 'booking.customer:id,name', 'confirmer:id,name'])
            ->withCount(['items', 'photos']);
    }

    protected function listColumns(): array
    {
        return [
            Column::make('number', 'رقم المهمة'),
            Column::make('type', 'النوع'),
            Column::make('booking', 'الحجز'),
            Column::make('due', 'الموعد')->sortable('due_sort'),
            Column::make('items', 'عدد الأغراض'),
            Column::make('status', 'الحالة'),
            Column::make('tags', 'الوسم'),
            Column::make('confirmer', 'المؤكِّد والوقت'),
            Column::make('photos', 'عدد الصور'),
        ];
    }

    /** As the prototype: the booking and the confirmation each take their own columns. */
    protected function listExportColumns(): array
    {
        return [
            Column::make('number', 'رقم المهمة'),
            Column::make('type', 'النوع')->value(fn (WarehouseTask $t) => $t->type->short()),
            Column::make('booking', 'رقم الحجز')->value(fn (WarehouseTask $t) => $t->booking?->number),
            Column::make('occasion', 'نوع المناسبة')->value(fn (WarehouseTask $t) => self::occasion($t)),
            Column::make('customer', 'العميل')->value(fn (WarehouseTask $t) => self::customer($t)),
            Column::make('due', 'الموعد')->value(fn (WarehouseTask $t) => WarehouseTasks::due($t)),
            Column::make('items', 'عدد الأغراض')->number()->value(fn (WarehouseTask $t) => $t->items_count),
            Column::make('status', 'الحالة')->value(fn (WarehouseTask $t) => $t->status->label()),
            Column::make('tags', 'الوسم')->value(fn (WarehouseTask $t) => implode('، ', array_map(fn ($tag) => __("statuses.tag.{$tag}"), WarehouseTasks::tags($t)))),
            Column::make('confirmer', 'المؤكِّد')->value(fn (WarehouseTask $t) => $t->confirmer?->name),
            Column::make('confirmed_at', 'وقت التأكيد')->value(fn (WarehouseTask $t) => $t->confirmed_at ? AmmanTime::dateTime($t->confirmed_at) : null),
            Column::make('photos', 'عدد الصور')->number()->value(fn (WarehouseTask $t) => $t->photos_count),
        ];
    }

    protected function listSearchColumns(): array
    {
        return ['warehouse_tasks.number', 'bookings.number'];
    }

    protected function listFilters(): array
    {
        $types = collect(WarehouseTaskType::cases())->mapWithKeys(fn (WarehouseTaskType $t) => [$t->value => $t->short()])->all();
        $statuses = collect(WarehouseTaskStatus::cases())->mapWithKeys(fn (WarehouseTaskStatus $s) => [$s->value => $s->label()])->all();
        $day = fn (string $ymd) => CarbonImmutable::parse($ymd, AmmanTime::ZONE);

        return [
            Filter::multi('type', 'النوع', $types)->using(fn (Builder $q, array $v) => $q->whereIn('warehouse_tasks.type', $v)),
            Filter::multi('st', 'الحالة', $statuses)->using(fn (Builder $q, array $v) => $q->whereIn('warehouse_tasks.status', $v)),
            Filter::period('per', 'الفترة')->using(fn (Builder $q, array $v) => $q
                ->when($v['from'] ?? '', fn (Builder $q, string $from) => $q->where('warehouse_tasks.due_at', '>=', $day($from)))
                ->when($v['to'] ?? '', fn (Builder $q, string $to) => $q->where('warehouse_tasks.due_at', '<', $day($to)->addDay()))),
            Filter::flag('late', 'متأخرة', fn (Builder $q) => WarehouseTasks::late($q)),
        ];
    }

    protected function listDefaultSort(): array
    {
        return ['due', 'asc'];
    }

    /** The booking's event type, or its own type when it has none (a rental, a sale). */
    public static function occasion(WarehouseTask $t): string
    {
        return $t->booking?->eventType?->name ?? $t->booking?->type?->label() ?? '—';
    }

    public static function customer(WarehouseTask $t): string
    {
        return $t->booking ? BookingsPage::customerName($t->booking) : '—';
    }

    /* ---------- #3 the details panel ---------- */

    public function openTask(int $id): void
    {
        if (! WarehouseTask::whereKey($id)->exists()) {
            $this->toast(msg('E-904'), 'e');

            return;
        }
        $this->taskId = $id;
    }

    public function closeTask(): void
    {
        $this->taskId = null;
    }

    #[Computed]
    public function task(): ?WarehouseTask
    {
        return $this->taskId
            ? WarehouseTask::query()->with(['items' => fn ($q) => $q->withThumb()->with('item'), 'photos', 'confirmer:id,name'])->find($this->taskId)
            : null;
    }

    public function render()
    {
        return view('livewire.warehouse.tasks')
            ->layout('components.layouts.app', ['title' => 'مهام المستودع', 'screen' => 'INV-06']);
    }
}
