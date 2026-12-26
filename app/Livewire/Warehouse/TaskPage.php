<?php

namespace App\Livewire\Warehouse;

use App\Enums\Role;
use App\Livewire\Warehouse\Concerns\ConfirmsWithPhotos;
use App\Models\WarehouseTask;
use App\Support\WarehouseTasks;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * What WH-02 (US-056) and WH-03 (US-057) share, as the prototype's taskPage(): one task with its state, what was changed
 * and its items, then the photos, the note and the confirmation (ConfirmsWithPhotos). It opens from a WH-01 card, the day
 * panel of the calendar (CAL-02) and N-18.
 *
 * He can work on it while it is open. A held, a cancelled or a confirmed task is there to look at.
 *
 * What he receives is read from warehouse_tasks by named columns, with the name and photo of each item: nothing of the
 * booking but the day its return opens on, no customer and no price (BR-004, A-75).
 *
 * A screen sets TYPE, its kind of task; SCREEN, its FSD number; and SAVED, its success message.
 */
abstract class TaskPage extends Component
{
    use ConfirmsWithPhotos;

    #[Locked]
    public int $taskId;

    /** Every request, Livewire's included (NFR-08). */
    public function boot(): void
    {
        abort_unless(in_array(auth()->user()?->role, [Role::SA, Role::WH], true), 403);
    }

    /** A task that is not there, or is of the other type, says E-904; a cancelled one opens, for its N-18. */
    public function mount(string $task): void
    {
        $record = WarehouseTask::query()->where('type', static::TYPE)->findOrFail($task);
        $this->taskId = $record->id;
        $this->openProof($record);
    }

    /* ---------- the photos, the note and the confirmation (ConfirmsWithPhotos) ---------- */

    protected function lockedRecord(): ?WarehouseTask
    {
        return WarehouseTask::query()->where('type', static::TYPE)->lockForUpdate()->find($this->taskId);
    }

    protected function closed(Model $record): ?string
    {
        return WarehouseTasks::closed($record);
    }

    protected function photoCollection(): string
    {
        return WarehouseTask::PHOTOS;
    }

    protected function logPhoto(string $action, Model $record, int $before, int $after): void
    {
        WarehouseTasks::log($action, $record, $before.' صور', $after.' صور');
    }

    protected function leave(): void
    {
        session()->flash('toast', ['text' => msg(static::SAVED), 'kind' => 's']);
        $this->redirectRoute('wh01');
    }

    public function render()
    {
        $task = WarehouseTask::query()
            ->select(['id', 'number', 'booking_id', 'type', 'due_at', 'status', 'is_modified', 'change_summary', 'note', 'confirmed_by', 'confirmed_at'])
            ->with(['items' => fn ($items) => $items->withThumb()->with('item:id,name')->orderBy('id'), 'photos', 'confirmer:id,name'])
            ->findOrFail($this->taskId);
        $this->photos['photos'] = $task->photos->map(fn ($photo) => ['id' => $photo->id, 'tmp' => null])->values()->all();

        return view('livewire.warehouse.task', ['task' => $task, 'opens' => WarehouseTasks::opensOn($task)])
            ->layout('components.layouts.app', ['title' => WarehouseTasks::title($task), 'screen' => static::SCREEN]);
    }
}
