<?php

namespace App\Support;

use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Models\Booking;
use App\Models\WarehouseTask;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * What every warehouse task screen shares (US-054): which tasks are still open, which are «متأخرة», the tags and the due
 * date as text. INV-06, BKG-07 «المستودع», WH-01 (US-055) and WH-02 (US-056) read them here; WH-03 (US-057) reads the same rules.
 */
final class WarehouseTasks
{
    /** The warehouse still has to confirm it: «جديدة» or «بانتظار الإرجاع». */
    private const OPEN = [WarehouseTaskStatus::New, WarehouseTaskStatus::Awaiting];

    public static function isOpen(WarehouseTask $t): bool
    {
        return in_array($t->status, self::OPEN, true);
    }

    /** The open tasks of a query, by the same rule. */
    public static function open(Builder $tasks): Builder
    {
        return $tasks->whereIn('warehouse_tasks.status', self::OPEN);
    }

    /**
     * «متأخرة» (approved review change, as the prototype): a prep task still «جديدة» on its due day or later, a return task
     * still «بانتظار الإرجاع» after its due day. Whole days in Amman time: the hour does not count.
     *
     * @return list<array{WarehouseTaskType, WarehouseTaskStatus, CarbonImmutable}> late when it is due before this moment
     */
    private static function lateRules(): array
    {
        $today = CarbonImmutable::now(AmmanTime::ZONE)->startOfDay();

        return [
            [WarehouseTaskType::Prep, WarehouseTaskStatus::New, $today->addDay()],
            [WarehouseTaskType::Return, WarehouseTaskStatus::Awaiting, $today],
        ];
    }

    public static function isLate(WarehouseTask $t): bool
    {
        foreach (self::lateRules() as [$type, $status, $before]) {
            if ($t->type === $type && $t->status === $status) {
                return $t->due_at !== null && $t->due_at->lt($before);
            }
        }

        return false;
    }

    /** The late tasks of a query, by the same rule. */
    public static function late(Builder $tasks): Builder
    {
        return $tasks->where(function (Builder $any) {
            foreach (self::lateRules() as [$type, $status, $before]) {
                $any->orWhere(fn (Builder $q) => $q->where('warehouse_tasks.type', $type->value)
                    ->where('warehouse_tasks.status', $status->value)
                    ->where('warehouse_tasks.due_at', '<', $before));
            }
        });
    }

    /** Puts the late tasks of a query first, by the same rule. */
    public static function lateFirst(Builder $tasks): Builder
    {
        $late = $values = [];
        foreach (self::lateRules() as [$type, $status, $before]) {
            $late[] = '(warehouse_tasks.type = ? AND warehouse_tasks.status = ? AND warehouse_tasks.due_at < ?)';
            array_push($values, $type->value, $status->value, $before);
        }

        return $tasks->orderByRaw('('.implode(' OR ', $late).') DESC', $values);
    }

    /** @return list<string> «معدّلة» (while open) and «متأخرة», as the keys of statuses.tag */
    public static function tags(WarehouseTask $t): array
    {
        return array_keys(array_filter(['edit' => $t->is_modified && self::isOpen($t), 'late' => self::isLate($t)]));
    }

    public static function due(WarehouseTask $t): string
    {
        return $t->due_at ? AmmanTime::dateTime($t->due_at) : 'بلا موعد';
    }

    /**
     * Why the keeper cannot work on a task any more: E-504 when it was cancelled or held, E-905 when someone else has
     * confirmed it; null while he can. WH-02 asks it before every write, and WH-03 (US-057) does the same.
     */
    public static function closed(WarehouseTask $t): ?string
    {
        return match (true) {
            self::isOpen($t) => null,
            in_array($t->status, [WarehouseTaskStatus::Cancelled, WarehouseTaskStatus::Suspended], true) => 'E-504',
            default => 'E-905',
        };
    }

    /** The keeper's screen of a task: WH-02 for a prep task, WH-03 for a return. */
    public static function url(WarehouseTask $t): string
    {
        return route($t->type === WarehouseTaskType::Prep ? 'wh02' : 'wh03', ['task' => $t->id]);
    }

    /** «تجهيز — الأحد 20/12/2026 3:00 م», the title of WH-02 (US-056). */
    public static function title(WarehouseTask $t): string
    {
        return $t->type->short().' — '.($t->due_at ? AmmanTime::dayLabel($t->due_at).' '.AmmanTime::time($t->due_at->format('H:i')) : self::due($t));
    }

    /** A line in the booking's «السجل», as the prototype: the task's number, before and after. */
    public static function log(string $action, WarehouseTask $t, string $from, string $to): void
    {
        Audit::log($action, Booking::query()->select('id')->find($t->booking_id), [Audit::row((string) $t->number, $from, $to)]);
    }
}
