<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Models\Booking;
use App\Models\User;
use App\Models\WarehouseTask;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

/**
 * What a change of a booking does to its warehouse tasks (BR-064, A-74, FSD 6.7.1): the one place for it.
 *
 * - moved(): the date or the time changed (BKG-13 in US-040, BKG-03 in US-087b);
 * - held(): the booking has no date any more (BKG-13): its tasks are «معلّقة»;
 * - itemsChanged(): its warehouse items were added, removed or changed (US-056 AC-3).
 *
 * A changed prep task goes back to «جديدة», even when it was «جاهزة», with the tag «معدّلة» and the change in words; a return
 * task stays «بانتظار الإرجاع». A returned or a cancelled task is left alone.
 *
 * Call them inside the save's transaction (they lock the tasks), and notify() with what they return after the commit.
 */
final class WarehouseTaskChanges
{
    public const MOVED = 'الموعد تغيّر';

    /** Between two changes of a task: «أُضيف: كرسي ×10 · تغيّر: ستاند من 2 إلى 3». */
    private const BETWEEN = ' · ';

    /** warehouse_tasks.change_summary. */
    private const LONGEST = 500;

    /**
     * The tasks take the booking's new date and time. While the booking is still «مؤجل» they wait for its date in BKG-13.
     *
     * @return list<array{0: WarehouseTask, 1: string, 2: string}> what notify() sends
     */
    public static function moved(Booking $b): array
    {
        if ($b->status === BookingStatus::Postponed) {
            return [];
        }

        // a rental that was handed over has nothing left to prepare: only its return follows the new date
        $handedOver = in_array($b->status, [BookingStatus::Delivered, BookingStatus::Returned], true);

        return self::live($b)->reject(fn (WarehouseTask $task) => $handedOver && $task->type === WarehouseTaskType::Prep)->values()->map(function (WarehouseTask $task) use ($b) {
            $task->due_at = $task->type === WarehouseTaskType::Prep ? ConfirmationEffects::prepDueAt($b) : ConfirmationEffects::returnDueAt($b);

            return self::changed($task, self::MOVED, reopen: true);
        })->all();
    }

    /** @return list<array{0: WarehouseTask, 1: string, 2: string}> */
    public static function held(Booking $b): array
    {
        return self::live($b)->map(function (WarehouseTask $task) {
            $task->update(['status' => WarehouseTaskStatus::Suspended, 'due_at' => null]);

            return [$task, 'task_suspended', ''];
        })->all();
    }

    /**
     * The tasks take the warehouse items the booking has now. The booking's first warehouse item makes both tasks, with N-17;
     * with its last one gone they are cancelled (FSD 6.7.1). A held task stays held. Nothing happens when they are the same.
     *
     * @return list<array{0: WarehouseTask, 1: string, 2: string}>
     */
    public static function itemsChanged(Booking $b): array
    {
        if (in_array($b->status, [BookingStatus::Draft, BookingStatus::Completed, BookingStatus::Cancelled], true)) {
            return [];
        }
        $lines = $b->items()->get();
        $items = ConfirmationEffects::warehouseLines($lines);
        $tasks = self::live($b);

        // a rental that was handed over: its prep is over, and only its return follows
        if (in_array($b->status, [BookingStatus::Delivered, BookingStatus::Returned], true)) {
            $tasks = $tasks->where('type', WarehouseTaskType::Return)->values();
            if ($tasks->isEmpty()) {
                return [];
            }
        }

        if ($tasks->isEmpty()) {
            $waits = $b->status === BookingStatus::Postponed;
            ConfirmationEffects::warehouseTasks($b, $lines, notify: ! $waits);

            return $waits ? self::held($b) : [];
        }
        if ($items === []) {
            return $tasks->map(function (WarehouseTask $task) {
                $task->update(['status' => WarehouseTaskStatus::Cancelled]);

                return [$task, 'task_cancelled', ''];
            })->all();
        }

        $out = [];
        foreach ($tasks as $task) {
            $change = self::difference($task, $items);
            if ($change !== '') {
                self::sync($task, $items);
                $out[] = self::changed($task, $change, reopen: $task->status !== WarehouseTaskStatus::Suspended);
            }
        }

        return $out;
    }

    /**
     * N-18 to every warehouse user: one for each task, with all of its changes. Call it after the commit.
     *
     * @param  list<array{0: WarehouseTask, 1: string, 2: string}>  $changes
     */
    public static function notify(array $changes): void
    {
        if ($changes === []) {
            return;
        }
        $warehouse = User::query()->where('role', Role::WH->value)->where('is_active', true)->get();
        foreach (collect($changes)->groupBy(fn (array $c) => $c[0]->id.' '.$c[1]) as $same) {
            [$task, $variant] = $same->first();
            Notices::send($warehouse, 'N-18', ['رقم_المهمة' => (string) $task->number, 'ملخص_التغيير' => $same->pluck(2)->implode(self::BETWEEN)], WarehouseTasks::url($task), $variant);
        }
    }

    /** @return Collection<int, WarehouseTask> the booking's tasks that a change still reaches, locked */
    private static function live(Booking $b): Collection
    {
        return WarehouseTask::query()->where('booking_id', $b->id)
            ->whereNotIn('status', [WarehouseTaskStatus::Cancelled->value, WarehouseTaskStatus::Returned->value])
            ->orderBy('id')->lockForUpdate()->get();
    }

    /** @return array{0: WarehouseTask, 1: string, 2: string} */
    private static function changed(WarehouseTask $task, string $change, bool $reopen): array
    {
        $task->fill(['is_modified' => true, 'change_summary' => self::summary($task, $change)]);
        if ($reopen) {
            // what he confirmed is not what the booking needs now
            $task->fill([
                'status' => $task->type === WarehouseTaskType::Prep ? WarehouseTaskStatus::New : WarehouseTaskStatus::Awaiting,
                'confirmed_by' => null,
                'confirmed_at' => null,
            ]);
        }
        $task->save();

        return [$task, 'task_changed', $change];
    }

    /** The changes since he last confirmed, so a second one does not hide the first; the oldest go when they do not fit. */
    private static function summary(WarehouseTask $task, string $change): string
    {
        $before = $task->is_modified && $task->change_summary !== null ? explode(self::BETWEEN, $task->change_summary) : [];
        $parts = array_values(array_unique([...$before, ...explode(self::BETWEEN, $change)]));
        while (count($parts) > 1 && mb_strlen(implode(self::BETWEEN, $parts)) > self::LONGEST) {
            array_shift($parts);
        }

        return Str::limit(implode(self::BETWEEN, $parts), self::LONGEST - 3);
    }

    /**
     * The items of a task against the booking's, in words (A-74): «أُضيف: كرسي ×10 · تغيّر: ستاند من 2 إلى 3 · حُذف: شموع ×30».
     *
     * @param  list<array{type: class-string, id: int, qty: int}>  $items
     */
    private static function difference(WarehouseTask $task, array $items): string
    {
        $total = function (iterable $rows): array {
            $out = [];
            foreach ($rows as [$type, $id, $qty]) {
                $out[$type.'#'.$id] = ($out[$type.'#'.$id] ?? 0) + $qty;
            }

            return $out;
        };
        $before = $total($task->items()->orderBy('id')->get()->map(fn ($row) => [$row->item_type, (int) $row->item_id, $row->qty]));
        $after = $total(array_map(fn (array $i) => [$i['type'], $i['id'], $i['qty']], $items));

        $name = function (string $key): string {
            [$type, $id] = explode('#', $key);

            return (string) ($type::withTrashed()->whereKey((int) $id)->value('name') ?? '—');
        };
        $words = ['أُضيف' => [], 'تغيّر' => [], 'حُذف' => []];
        foreach ($after as $key => $qty) {
            if (! isset($before[$key])) {
                $words['أُضيف'][] = $name($key).' ×'.$qty;
            } elseif ($before[$key] !== $qty) {
                $words['تغيّر'][] = $name($key).' من '.$before[$key].' إلى '.$qty;
            }
        }
        foreach (array_diff_key($before, $after) as $key => $qty) {
            $words['حُذف'][] = $name($key).' ×'.$qty;
        }

        return collect($words)->filter()->map(fn (array $list, string $what) => $what.': '.implode('، ', $list))->implode(self::BETWEEN);
    }

    /**
     * One row per line, as on confirmation. A row that stays the same keeps its «جُهّز»; a new or a changed one is not ticked.
     *
     * @param  list<array{type: class-string, id: int, qty: int}>  $items
     */
    private static function sync(WarehouseTask $task, array $items): void
    {
        $left = $task->items()->orderBy('id')->get()->keyBy('id');
        foreach ($items as $i) {
            $same = $left->filter(fn ($row) => $row->item_type === $i['type'] && (int) $row->item_id === $i['id']);
            $row = $same->firstWhere('qty', $i['qty']) ?? $same->first();
            if ($row === null) {
                $task->items()->create(['item_type' => $i['type'], 'item_id' => $i['id'], 'qty' => $i['qty']]);

                continue;
            }
            $left->forget($row->id);
            if ($row->qty !== $i['qty']) {
                $row->update(['qty' => $i['qty'], 'checked' => false]);
            }
        }
        $left->each->delete();
    }
}
