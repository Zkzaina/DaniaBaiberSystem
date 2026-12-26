<?php

namespace App\Support;

use App\Enums\Role;
use App\Enums\WarehouseTaskStatus;
use App\Models\Booking;
use App\Models\User;
use App\Models\WarehouseTask;
use Illuminate\Support\Facades\DB;

/**
 * What the warehouse keeper's confirmation writes (BR-062). The screen has locked the task and checked it
 * (App\Livewire\Warehouse\Concerns\ConfirmsWithPhotos), and this runs in the same transaction. US-057 adds the return.
 */
final class WarehouseConfirmations
{
    /**
     * WH-02 «تأكيد الجاهزية»: the task is «جاهزة» without the tag «معدّلة», with the confirmer and the time; a line in the
     * booking's «السجل»; and N-14, with the note, to the booking's follower and every manager after the commit. This is the
     * only place of WH-02 that reads the booking, and nothing of it goes back to the keeper (BR-004).
     */
    public static function ready(WarehouseTask $task, User $by): void
    {
        $from = $task->status->label();
        $photos = $task->photos()->count();
        $task->update([
            'status' => WarehouseTaskStatus::Ready,
            'is_modified' => false,
            'change_summary' => null,
            'confirmed_by' => $by->id,
            'confirmed_at' => now(),
        ]);
        WarehouseTasks::log('confirm_prep', $task, $from, $task->status->label().' — '.$photos.' صور');

        $b = Booking::query()->findOrFail($task->booking_id);
        $vars = ['رقم_الحجز' => (string) $b->number, 'التاريخ' => $b->list_at ? AmmanTime::date($b->list_at) : '—', 'عدد_الصور' => $photos];
        if (filled($task->note)) {
            $vars['الملاحظة'] = $task->note;
        }
        DB::afterCommit(fn () => Notices::send(
            User::query()->where('is_active', true)
                ->where(fn ($q) => $q->where('role', Role::AD->value)->orWhere('id', $b->responsible_user_id))->get(),
            'N-14', $vars, route('bkg07', ['booking' => $b->id, 'tab' => 'warehouse'])));
    }
}
