<?php

namespace App\Support;

use App\Enums\Role;
use App\Enums\WarehouseTaskStatus;
use App\Models\Booking;
use App\Models\User;
use App\Models\WarehouseTask;
use Illuminate\Support\Facades\DB;

/**
 * What the warehouse keeper's confirmation writes (BR-062, BR-063). The screen has locked the task and checked it
 * (App\Livewire\Warehouse\Concerns\ConfirmsWithPhotos), and this runs in the same transaction. It is the one place of WH-02
 * and WH-03 that reads who the booking belongs to, and nothing of it goes back to the keeper (BR-004).
 */
final class WarehouseConfirmations
{
    /** WH-02 «تأكيد الجاهزية» (US-056): the task is «جاهزة», and N-14 goes out with the number of photos and the note. */
    public static function ready(WarehouseTask $task, User $by): void
    {
        $photos = self::close($task, $by, WarehouseTaskStatus::Ready, 'confirm_prep');
        $b = Booking::query()->findOrFail($task->booking_id);
        $vars = ['رقم_الحجز' => (string) $b->number, 'التاريخ' => $b->list_at ? AmmanTime::date($b->list_at) : '—', 'عدد_الصور' => $photos];
        if (filled($task->note)) {
            $vars['الملاحظة'] = $task->note;
        }
        self::tell($b, 'N-14', $vars);
    }

    /** WH-03 «تأكيد الإرجاع» (US-057): the task is «تم الإرجاع», which passes the check of BKG-15 (W-102), and N-15 goes out. */
    public static function returned(WarehouseTask $task, User $by): void
    {
        self::close($task, $by, WarehouseTaskStatus::Returned, 'confirm_return');
        $b = Booking::query()->findOrFail($task->booking_id);
        self::tell($b, 'N-15', ['رقم_الحجز' => (string) $b->number]);
    }

    /**
     * The task in its last state, without the tag «معدّلة», with who confirmed it and when, and a line in the booking's «السجل».
     *
     * @return int how many photos it was confirmed with
     */
    private static function close(WarehouseTask $task, User $by, WarehouseTaskStatus $status, string $action): int
    {
        $from = $task->status->label();
        $photos = $task->photos()->count();
        $task->update([
            'status' => $status,
            'is_modified' => false,
            'change_summary' => null,
            'confirmed_by' => $by->id,
            'confirmed_at' => now(),
        ]);
        WarehouseTasks::log($action, $task, $from, $status->label().' — '.$photos.' صور');

        return $photos;
    }

    /**
     * To the booking's follower and every manager, after the commit; it opens «المستودع» of BKG-07.
     *
     * @param  array<string, string|int>  $vars
     */
    private static function tell(Booking $b, string $code, array $vars): void
    {
        DB::afterCommit(fn () => Notices::send(
            User::query()->where('is_active', true)
                ->where(fn ($q) => $q->where('role', Role::AD->value)->orWhere('id', $b->responsible_user_id))->get(),
            $code, $vars, route('bkg07', ['booking' => $b->id, 'tab' => 'warehouse'])));
    }
}
