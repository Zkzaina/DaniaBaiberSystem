<?php

namespace App\Support;

use App\Enums\CommissionKind;
use App\Enums\Role;
use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Messaging\Messenger;
use App\Models\Booking;
use App\Models\Commission;
use App\Models\EventType;
use App\Models\User;
use App\Models\WarehouseTask;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * US-087b: what a saved change to a confirmed or postponed event sends and updates (BR-123, BR-064, A-37).
 *
 * plan() compares the booking as it is saved with the form's values, before anything is written (review change). It
 * says who gets a message (C-113 lists them), and what the commission and the warehouse tasks must follow. apply() writes
 * those changes inside the save's transaction; notify() sends the messages only after the commit.
 *
 * Which change sends what (FSD BKG-03 rule 4 and the review changes):
 *  - date, time, venue, map link or address: N-07 to the customer (with a number), N-03 to every assigned freelancer;
 *    open warehouse tasks take the new day and the tag «معدّلة» (N-18 task_changed).
 *  - event type: the same as above, and N-11 to the suppliers of the booking.
 *  - final price: no message (AC-2); the booking's commission line is re-computed (A-37).
 *  - anything else (branch, customer, notes): no message.
 */
final class BookingChanges
{
    private const SCHEDULE = ['event_date', 'starts_at', 'ends_at'];

    private const PLACE = ['venue', 'map_url', 'address'];

    /**
     * @param  array<string, mixed>  $values  the form's values, as EventBookingForm::values() gives them
     * @return array{
     *     message: bool, schedule: bool, summary: string, recipients: list<array{type: string, id: int, name: string, phone: ?string, roles: string}>,
     *     commission: ?array{id: int, base: int, amount: int}, audit: list<array{field: string, from: ?string, to: ?string}>
     * }
     */
    public static function plan(Booking $saved, array $values): array
    {
        $probe = clone $saved;
        $probe->fill($values);
        $dirty = array_keys($probe->getDirty());

        $schedule = array_intersect($dirty, self::SCHEDULE) !== [];
        $place = array_intersect($dirty, self::PLACE) !== [];
        $type = in_array('event_type_id', $dirty, true);
        $message = $schedule || $place || $type;

        $commission = null;
        $audit = [];
        if (in_array('final_price_fils', $dirty, true)) {
            $commission = self::commissionOf($saved, (int) $probe->final_price_fils);
            if ($commission !== null) {
                $audit[] = Audit::row('العمولة', money($commission['old']), money($commission['amount']));
            }
        }

        return [
            'message' => $message,
            'schedule' => $schedule,
            'summary' => $message ? self::summary($saved, $probe, $dirty) : '',
            'recipients' => $message ? self::recipients($saved, $type) : [],
            'commission' => $commission,
            'audit' => $audit,
        ];
    }

    /**
     * After the save, inside its transaction: the commission line takes the new price, and the open warehouse tasks take
     * the new day when the time changed. Returns [task, N-18 variant] for each task that moved.
     *
     * @param  array{schedule: bool, commission: ?array{id: int, user: int, rate: int, paid: bool, delta_base: int, delta_amount: int, line_base: int, line_amount: int}}  $plan
     * @return list<array{0: WarehouseTask, 1: string}>
     */
    public static function apply(Booking $fresh, array $plan): array
    {
        $c = $plan['commission'];
        if ($c !== null && $c['paid']) {
            // the month of the line is paid (A-90): the line stays as it was paid, and the difference goes to this month
            Commission::create([
                'user_id' => $c['user'],
                'month' => Commissions::currentMonth(),
                'kind' => CommissionKind::Adjustment,
                'booking_id' => $fresh->id,
                'source_date' => CarbonImmutable::now(AmmanTime::ZONE)->toDateString(),
                'base_fils' => $c['delta_base'],
                'rate' => $c['rate'],
                'amount_fils' => $c['delta_amount'],
            ]);
        } elseif ($c !== null) {
            Commission::query()->whereKey($c['id'])
                ->update(['base_fils' => $c['line_base'], 'amount_fils' => $c['line_amount']]);
        }

        return $plan['schedule'] ? self::moveTasks($fresh) : [];
    }

    /**
     * After the commit (never inside the transaction, so a failed save sends nothing): N-07 to the customer, N-03 to each
     * freelancer, N-11 to each supplier, and N-18 to the warehouse for each task that moved.
     *
     * @param  array{message: bool, summary: string, recipients: list<array{type: string, id: int, name: string, phone: ?string, roles: string}>}  $plan
     * @param  list<array{0: WarehouseTask, 1: string}>  $tasks
     */
    public static function notify(Booking $b, array $plan, array $tasks): void
    {
        if ($plan['message']) {
            $start = $b->starts_at ? self::hm($b->starts_at) : '';
            $vars = [
                'رقم_الحجز' => (string) $b->number,
                'ملخص_التغيير' => $plan['summary'],
                'التاريخ' => $b->event_date ? AmmanTime::date($b->event_date) : '',
                'الوقت' => $start !== '' ? AmmanTime::time($start) : '',
                'المكان' => (string) $b->venue,
            ];
            $messenger = app(Messenger::class);
            foreach ($plan['recipients'] as $r) {
                $code = match ($r['type']) {
                    'customer' => 'N-07',
                    'freelancer' => 'N-03',
                    default => 'N-11',
                };
                $messenger->toRecipient($r['type'], $r['id'], $r['phone'], $code, [...$vars, 'الدور' => $r['roles']], $b->id);
            }
        }

        if ($tasks !== []) {
            $warehouse = User::query()->where('role', Role::WH->value)->where('is_active', true)->get();
            foreach ($tasks as [$task, $variant]) {
                $link = route($task->type === WarehouseTaskType::Prep ? 'wh02' : 'wh03', ['task' => $task->id]);
                Notices::send($warehouse, 'N-18', ['رقم_المهمة' => (string) $task->number, 'ملخص_التغيير' => 'الموعد تغيّر'], $link, $variant);
            }
        }
    }

    /**
     * The C-113 names: the customer (when she has a number), every assigned freelancer, and the suppliers only when the
     * event type changes (they get N-11).
     *
     * @return list<array{type: string, id: int, name: string, phone: ?string, roles: string}>
     */
    private static function recipients(Booking $b, bool $withSuppliers): array
    {
        $roles = $b->assignments()->whereNotNull('freelancer_id')->with('role')->get()
            ->groupBy('freelancer_id')
            ->map(fn ($rows) => $rows->map(fn ($a) => $a->role?->name)->filter()->unique()->implode('، '));

        $out = [];
        foreach (BookingPostponement::parties($b) as $party) {
            if ($party['type'] === 'supplier' && ! $withSuppliers) {
                continue;
            }
            $out[] = [...$party, 'roles' => $party['type'] === 'freelancer' ? (string) ($roles[$party['id']] ?? '') : ''];
        }

        return $out;
    }

    /** The text of the change, as N-03, N-07 and N-11 show it: «التاريخ من … إلى …، الوقت من … إلى …». */
    private static function summary(Booking $saved, Booking $probe, array $dirty): string
    {
        $parts = [];
        if (in_array('event_date', $dirty, true)) {
            $parts[] = 'التاريخ من '.($saved->event_date ? AmmanTime::date($saved->event_date) : 'بدون تاريخ')
                .' إلى '.($probe->event_date ? AmmanTime::date($probe->event_date) : 'بدون تاريخ');
        }
        if (array_intersect($dirty, ['starts_at', 'ends_at']) !== []) {
            $parts[] = 'الوقت من '.self::span($saved).' إلى '.self::span($probe);
        }
        if (in_array('venue', $dirty, true)) {
            $parts[] = 'المكان من «'.($saved->venue ?: 'بدون مكان').'» إلى «'.($probe->venue ?: 'بدون مكان').'»';
        }
        if (in_array('map_url', $dirty, true)) {
            $parts[] = 'رابط الخريطة تغيّر';
        }
        if (in_array('address', $dirty, true)) {
            $parts[] = 'العنوان تغيّر';
        }
        if (in_array('event_type_id', $dirty, true)) {
            $parts[] = 'نوع المناسبة من «'.(EventType::query()->find($saved->event_type_id)?->name ?? '—')
                .'» إلى «'.(EventType::query()->find($probe->event_type_id)?->name ?? '—').'»';
        }

        return implode('، ', $parts);
    }

    /** «7:30 م – 10:00 م», or a dash for a missing time. */
    private static function span(Booking $b): string
    {
        $from = $b->starts_at ? self::hm($b->starts_at) : null;
        $to = $b->ends_at ? self::hm($b->ends_at) : null;

        return ($from ? AmmanTime::time($from) : '—').' – '.($to ? AmmanTime::time($to) : '—');
    }

    private static function hm(CarbonInterface $at): string
    {
        return CarbonImmutable::instance($at)->setTimezone(AmmanTime::ZONE)->format('H:i');
    }

    /**
     * The commission of the booking for its new price, rounded as ConfirmationEffects rounds it (A-37). The booking's net
     * base and amount come from all its lines (the counted line and its adjustments). When the line's month is not paid,
     * the line itself takes the difference; when it is paid (A-90), the difference is written as an adjustment in the
     * current month (see apply()).
     *
     * @return array{id: int, user: int, rate: int, paid: bool, delta_base: int, delta_amount: int, line_base: int, line_amount: int, amount: int, old: int}|null
     */
    private static function commissionOf(Booking $b, int $newPriceFils): ?array
    {
        $line = Commission::query()->where('booking_id', $b->id)->where('kind', CommissionKind::Commission->value)->first();
        if ($line === null) {
            return null;
        }

        $lines = Commission::query()->where('booking_id', $b->id)
            ->whereIn('kind', [CommissionKind::Commission->value, CommissionKind::Adjustment->value])->get();
        $baseNow = (int) $lines->sum('base_fils');
        $amountNow = (int) $lines->sum('amount_fils');
        if ($baseNow === $newPriceFils) {
            return null;
        }

        $rate = (int) $line->rate;
        $amount = intdiv($newPriceFils * $rate + 5000, 10000);

        return [
            'id' => $line->id,
            'user' => (int) $line->user_id,
            'rate' => $rate,
            'paid' => Commissions::isPaid((int) $line->user_id, (string) $line->month),
            'delta_base' => $newPriceFils - $baseNow,
            'delta_amount' => $amount - $amountNow,
            'line_base' => (int) $line->base_fils + ($newPriceFils - $baseNow),
            'line_amount' => (int) $line->amount_fils + ($amount - $amountNow),
            'amount' => $amount,
            'old' => $amountNow,
        ];
    }

    /**
     * BR-064: an open task follows the new time. Its due day is computed again and it shows «معدّلة»; a held (suspended) or
     * finished task is left alone.
     *
     * @return list<array{0: WarehouseTask, 1: string}>
     */
    private static function moveTasks(Booking $fresh): array
    {
        $out = [];
        WarehouseTask::query()->where('booking_id', $fresh->id)
            ->whereNotIn('status', [WarehouseTaskStatus::Cancelled->value, WarehouseTaskStatus::Returned->value, WarehouseTaskStatus::Suspended->value])
            ->get()
            ->each(function (WarehouseTask $task) use ($fresh, &$out) {
                $prep = $task->type === WarehouseTaskType::Prep;
                $task->update([
                    'due_at' => $prep ? ConfirmationEffects::prepDueAt($fresh) : ConfirmationEffects::returnDueAt($fresh),
                    'is_modified' => true,
                    'change_summary' => 'الموعد تغيّر',
                ]);
                $out[] = [$task, 'task_changed'];
            });

        return $out;
    }
}
