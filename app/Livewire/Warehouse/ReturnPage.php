<?php

namespace App\Livewire\Warehouse;

use App\Enums\WarehouseTaskType;
use App\Support\Refusal;
use App\Support\WarehouseConfirmations;
use App\Support\WarehouseTasks;
use Illuminate\Database\Eloquent\Model;

/**
 * WH-03 · تنفيذ الإرجاع (US-057): the keeper photographs what came back and confirms the return (BR-063), while the task is
 * «بانتظار الإرجاع» and from the booking's own day (A-76). The photos are the reference for any damage or loss: there is no
 * «جُهّز» here, and no damage or quantity is stored. The rest is TaskPage.
 */
class ReturnPage extends TaskPage
{
    protected const TYPE = WarehouseTaskType::Return;

    protected const SCREEN = 'WH-03';

    protected const SAVED = 'S-502';

    protected function confirmed(Model $record): void
    {
        if (WarehouseTasks::opensOn($record) !== null) {
            throw new Refusal(['E-503', []]);
        }
        WarehouseConfirmations::returned($record, auth()->user());
    }
}
