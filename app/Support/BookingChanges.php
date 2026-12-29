<?php

namespace App\Support;

use App\Enums\BookingType;
use App\Enums\CommissionKind;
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
 *  - the lines: what BookingLineChanges says (N-10 and N-11 to the suppliers, the payables, the stock), and N-18 when the
 *    warehouse items changed.
 *  - final price: no message (AC-2); the booking's commission line is re-computed (A-37).
 *  - anything else (branch, customer, notes): no message.
 */
final class BookingChanges
{
    private const SCHEDULE = ['event_date', 'starts_at', 'ends_at'];

    private const PLACE = ['venue', 'map_url', 'address'];

    /**
     * @param  array<string, mixed>  $values  the form's values, as EventBookingForm::values() gives them
     * @param  list<array<string, mixed>>  $rows  the form's lines (BookingLines)
     * @return array{
     *     schedule: bool, summary: string, recipients: list<array<string, mixed>>, lines: array<string, mixed>,
     *     commission: ?array{id: int, base: int, amount: int}, audit: list<array{field: string, from: ?string, to: ?string}>
     * }
     */
    public static function plan(Booking $saved, array $values, array $rows): array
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

        $summary = $message ? self::summary($saved, $probe, $dirty) : '';
        $lines = BookingLineChanges::plan($saved, $rows);
        // the suppliers hear about a new event type, and about a new date of a rental (BKG-05: N-11)
        $general = $type || ($schedule && $saved->type === BookingType::Rental) ? $summary : null;

        return [
            'schedule' => $schedule,
            'summary' => $summary,
            'recipients' => [...($message ? self::recipients($saved) : []), ...BookingLineChanges::recipients($lines, $general)],
            'lines' => $lines,
            'commission' => $commission,
            'audit' => [...$audit, ...$lines['audit']],
        ];
    }

    /** The names C-113 lists, each once. @return list<string> */
    public static function names(array $plan): array
    {
        return collect($plan['recipients'])->unique(fn (array $r) => $r['type'].$r['id'])->pluck('name')->values()->all();
    }

    /**
     * After the save, inside its transaction: the lines with their stock and payables, the commission line takes the new price,
     * and the open warehouse tasks take the new day and the new items. Returns what WarehouseTaskChanges::notify() sends.
     *
     * @param  array<int, int>  $stock  what BookingLineChanges::reserve() answered before the save
     * @param  array{schedule: bool, lines: array, commission: ?array{id: int, user: int, rate: int, paid: bool, delta_base: int, delta_amount: int, line_base: int, line_amount: int}}  $plan
     * @return list<array{0: WarehouseTask, 1: string, 2: string}>
     */
    public static function apply(Booking $fresh, array $plan, array $stock, User $actor): array
    {
        $changed = $plan['lines']['audit'] !== [];
        if ($changed) {
            BookingLineChanges::apply($fresh, $plan['lines'], $stock, $actor);
        }
        if ($plan['schedule']) {
            BookingLineChanges::moveDueDates($fresh);
        }

        $c = $plan['commission'];
        if ($c !== null && $c['paid']) {
            // the month of the line is paid (A-90): the line stays as it was paid, and the difference goes to this month
            Commission::create([
                'user_id' => $c['user'],
                'month' => Commissions::openMonth($c['user']),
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

        $moved = $plan['schedule'] ? WarehouseTaskChanges::moved($fresh) : [];
        $items = $changed ? WarehouseTaskChanges::itemsChanged($fresh) : [];
        $gone = array_map(fn (array $c) => $c[0]->id, array_filter($items, fn (array $c) => $c[1] === 'task_cancelled'));

        // a task that the same save cancelled is only cancelled
        return [...array_filter($moved, fn (array $c) => ! in_array($c[0]->id, $gone, true)), ...$items];
    }

    /**
     * After the commit (never inside the transaction, so a failed save sends nothing): N-07 to the customer, N-03 to each
     * freelancer, N-10 or N-11 to each supplier, and N-18 to the warehouse for each task that changed.
     *
     * @param  array{summary: string, recipients: list<array<string, mixed>>, lines: array}  $plan
     * @param  list<array{0: WarehouseTask, 1: string, 2: string}>  $tasks
     */
    public static function notify(Booking $b, array $plan, array $tasks): void
    {
        if ($plan['recipients'] !== []) {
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
                if ($r['type'] === 'supplier') {
                    match ($r['send']) {
                        'N-10' => BookingLineChanges::sendNew($b, $plan['lines'], $r['id']),
                        'N-11-removed' => BookingLineChanges::sendRemoved($b, $r),
                        default => $messenger->toRecipient('supplier', $r['id'], $r['phone'], 'N-11', ['ملخص_التغيير' => $r['summary']] + $vars, $b->id),
                    };

                    continue;
                }
                $code = $r['type'] === 'customer' ? 'N-07' : 'N-03';
                $messenger->toRecipient($r['type'], $r['id'], $r['phone'], $code, [...$vars, 'الدور' => $r['roles']], $b->id);
            }
        }

        WarehouseTaskChanges::notify($tasks);
    }

    /**
     * The customer (when she has a number) and every assigned freelancer; the suppliers come from BookingLineChanges.
     *
     * @return list<array{type: string, id: int, name: string, phone: ?string, roles: string}>
     */
    private static function recipients(Booking $b): array
    {
        $roles = $b->assignments()->whereNotNull('freelancer_id')->with('role')->get()
            ->groupBy('freelancer_id')
            ->map(fn ($rows) => $rows->map(fn ($a) => $a->role?->name)->filter()->unique()->implode('، '));

        $out = [];
        foreach (BookingPostponement::parties($b) as $party) {
            if (in_array($party['type'], ['user', 'supplier'], true)) {   // N-03 has no text for a user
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
        if ($saved->type === BookingType::Rental) {
            foreach (['starts_at' => 'موعد الاستلام', 'ends_at' => 'موعد الإرجاع'] as $key => $label) {
                if (in_array($key, $dirty, true)) {
                    $parts[] = $label.' من '.self::moment($saved->{$key}).' إلى '.self::moment($probe->{$key});
                }
            }
            $dirty = array_diff($dirty, self::SCHEDULE);
        }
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

    private static function moment(?CarbonInterface $at): string
    {
        return $at ? AmmanTime::dateTime($at) : '—';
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
}
