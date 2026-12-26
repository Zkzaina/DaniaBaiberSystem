<?php

namespace App\Livewire\Warehouse;

use App\Enums\Role;
use App\Enums\WarehouseTaskType;
use App\Livewire\Warehouse\Concerns\ConfirmsWithPhotos;
use App\Models\WarehouseTask;
use App\Support\WarehouseConfirmations;
use App\Support\WarehouseTasks;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * WH-02 · تنفيذ التجهيز (US-056): the keeper ticks the items of a prep task, photographs them and confirms that they are
 * ready (BR-062). It opens from a WH-01 card, the day panel of the calendar (CAL-02), N-17 and N-18. The photos, the note
 * and the confirmation are ConfirmsWithPhotos, shared with WH-03 and WH-05.
 *
 * He can work on it while it is «جديدة». A held, a cancelled or a ready task is there to look at.
 *
 * What he receives is read from warehouse_tasks by named columns, with the name and photo of each item: nothing of the
 * booking, no customer and no price (BR-004, A-75).
 */
class PrepPage extends Component
{
    use ConfirmsWithPhotos;

    #[Locked]
    public int $taskId;

    /** Every request, Livewire's included (NFR-08). */
    public function boot(): void
    {
        abort_unless(in_array(auth()->user()?->role, [Role::SA, Role::WH], true), 403);
    }

    /** A task that is not there, or is a return, says E-904; a cancelled one opens, for its N-18. */
    public function mount(string $task): void
    {
        $record = WarehouseTask::query()->where('type', WarehouseTaskType::Prep)->findOrFail($task);
        $this->taskId = $record->id;
        $this->openProof($record);
    }

    /** Field 1 «جُهّز»: his own checklist, saved with the task as he goes. */
    public function tick(int $itemId, bool $checked): void
    {
        $this->write(fn (WarehouseTask $task) => $task->items()->whereKey($itemId)->update(['checked' => $checked]));
    }

    /* ---------- the photos, the note and the confirmation (ConfirmsWithPhotos) ---------- */

    protected function lockedRecord(): ?WarehouseTask
    {
        return WarehouseTask::query()->where('type', WarehouseTaskType::Prep)->lockForUpdate()->find($this->taskId);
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

    protected function confirmed(Model $record): void
    {
        WarehouseConfirmations::ready($record, auth()->user());
    }

    protected function leave(): void
    {
        session()->flash('toast', ['text' => msg('S-501'), 'kind' => 's']);
        $this->redirectRoute('wh01');
    }

    public function render()
    {
        $task = WarehouseTask::query()
            ->select(['id', 'number', 'type', 'due_at', 'status', 'is_modified', 'change_summary', 'note', 'confirmed_by', 'confirmed_at'])
            ->with(['items' => fn ($items) => $items->withThumb()->with('item:id,name')->orderBy('id'), 'photos', 'confirmer:id,name'])
            ->findOrFail($this->taskId);
        $this->photos['photos'] = $task->photos->map(fn ($photo) => ['id' => $photo->id, 'tmp' => null])->values()->all();

        return view('livewire.warehouse.prep', ['task' => $task])
            ->layout('components.layouts.app', ['title' => WarehouseTasks::title($task), 'screen' => 'WH-02']);
    }
}
