<?php

namespace App\Livewire\Warehouse;

use App\Enums\WarehouseTaskType;
use App\Models\WarehouseTask;
use App\Support\WarehouseConfirmations;
use Illuminate\Database\Eloquent\Model;

/**
 * WH-02 · تنفيذ التجهيز (US-056): the keeper ticks the items of a prep task, photographs them and confirms that they are
 * ready (BR-062), while the task is «جديدة». N-17 opens it too. The rest is TaskPage.
 */
class PrepPage extends TaskPage
{
    protected const TYPE = WarehouseTaskType::Prep;

    protected const SCREEN = 'WH-02';

    protected const SAVED = 'S-501';

    /** Field 1 «جُهّز»: his own checklist, saved with the task as he goes. */
    public function tick(int $itemId, bool $checked): void
    {
        $this->write(fn (WarehouseTask $task) => $task->items()->whereKey($itemId)->update(['checked' => $checked]));
    }

    protected function confirmed(Model $record): void
    {
        WarehouseConfirmations::ready($record, auth()->user());
    }
}
