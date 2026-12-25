<?php

namespace App\Support;

use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Models\WarehouseTask;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * What every warehouse task screen shares (US-054): which tasks are still open, which are «متأخرة», the tags and the due
 * date as text. INV-06, BKG-07 «المستودع» and WH-01 (US-055) read them here; WH-02 and WH-03 (US-056, US-057) read the same rules.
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
}
