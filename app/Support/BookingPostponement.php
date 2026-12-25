<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\LineType;
use App\Enums\PayableStatus;
use App\Enums\Role;
use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Exceptions\VersionConflict;
use App\Livewire\Bookings\BookingPage;
use App\Messaging\Messenger;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Payable;
use App\Models\User;
use App\Models\WarehouseTask;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * BKG-13 «تأجيل الحجز أو تحديد موعده» (US-040): the one place that postpones a booking or sets its new date.
 * - Postponing with no date (confirmed → مؤجل): the booking keeps its deposit (BR-037); its date moves to postponed_from;
 *   its open warehouse tasks are held («معلّقة», no date); N-06 («بدون موعد») to the customer, the freelancers and the suppliers.
 * - A new date (confirmed → stays مؤكد; مؤجل → مؤكد): the date, the times and the rental's pickup and return change; the
 *   open tasks take the new date with the tag «معدّلة» (N-18); the due dates of the open payables move to the new day;
 *   N-06 with both dates goes out.
 * Every write is one transaction under a row lock with the version the window opened (E-905). The audit keeps the
 * previous and new dates, the status and the reason; the reason never goes into a message (BR-123: only those affected).
 */
final class BookingPostponement
{
    /**
     * @param  ?array{start: CarbonImmutable, end: CarbonImmutable}  $when  the new time (a rental: pickup and return); null postpones with no date
     * @return bool false when nothing was saved (the action is not allowed now, or the booking is postponed already)
     *
     * @throws Refusal E-119 when the new time is the current one
     * @throws VersionConflict E-905 when someone saved the booking after it was opened
     */
    public static function postpone(Booking $booking, int $openedVersion, ?array $when, ?string $reason, ?User $actor): bool
    {
        $reason = filled($reason) ? trim($reason) : null;

        return DB::transaction(function () use ($booking, $openedVersion, $when, $reason, $actor) {
            $b = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ((int) $b->version !== $openedVersion) {
                throw new VersionConflict;
            }
            if (! BookingPage::can($b, 'postpone')) {
                return false;
            }

            $from = $b->status;
            // without a date only a confirmed booking is postponed; a postponed one gets its date (BKG-13 #1)
            if ($when === null && $from !== BookingStatus::Confirmed) {
                return false;
            }

            $current = self::current($b);
            if ($when !== null && $current !== null && $current[0]->equalTo($when['start']) && $current[1]->equalTo($when['end'])) {
                throw new Refusal(['E-119', []]);
            }

            $now = CarbonImmutable::now(AmmanTime::ZONE);
            $stored = $b->postponed_from;
            $previous = $from === BookingStatus::Postponed
                ? ($stored ? CarbonImmutable::instance($stored) : null)
                : ($current[0] ?? null);
            $to = $when === null ? BookingStatus::Postponed : BookingStatus::Confirmed;

            $values = [
                'status' => $to->value,
                'postponed_without_date' => $when === null,
                'postponed_from' => $previous,
                'postponed_at' => $now,
                'postpone_reason' => $reason,
            ];
            if ($when === null) {
                $values += ['event_date' => null, 'starts_at' => null, 'ends_at' => null, 'delivery_at' => null, 'return_at' => null];
            } elseif ($b->type === BookingType::Rental) {
                $values += ['delivery_at' => $when['start'], 'return_at' => $when['end']];
            } else {
                $values += ['event_date' => $when['start']->toDateString(), 'starts_at' => $when['start'], 'ends_at' => $when['end']];
            }
            $values += ['version' => $b->version + 1, 'updated_at' => $now];
            Booking::query()->whereKey($b->id)->update($values);

            $fresh = Booking::query()->findOrFail($b->id);
            $rows = [Audit::row('الموعد', self::text($previous), self::text($when['start'] ?? null))];
            if ($from !== $to) {
                $rows[] = Audit::row('الحالة', $from->label(), $to->label());
            }
            if ($reason !== null) {
                $rows[] = Audit::row('سبب التأجيل', Audit::NONE, $reason);
            }
            Audit::log(Audit::UPDATE, $b, $rows, $actor);

            $tasks = self::moveTasks($fresh, $when === null);
            if ($when !== null) {
                self::moveDueDates($fresh);
            }

            $bookingId = $b->id;
            $new = $when['start'] ?? null;
            DB::afterCommit(fn () => self::notify($bookingId, $previous, $new, $tasks));

            return true;
        });
    }

    /** The current time of the booking: its start and end (a rental: pickup and return), or null when it has none. */
    public static function current(Booking $b): ?array
    {
        $start = $b->type === BookingType::Rental ? $b->delivery_at : $b->starts_at;
        $end = $b->type === BookingType::Rental ? $b->return_at : $b->ends_at;

        return $start && $end ? [CarbonImmutable::instance($start), CarbonImmutable::instance($end)] : null;
    }

    /**
     * Who gets N-06 (BR-123): the customer when she has a number, every assigned freelancer and every supplier of the booking.
     *
     * @return list<array{type: string, id: int, name: string, phone: ?string}>
     */
    public static function parties(Booking $b): array
    {
        $out = [];
        $customer = $b->customer;
        if ($customer && filled($customer->whatsapp ?: $customer->phone)) {
            $out[] = ['type' => 'customer', 'id' => $customer->id, 'name' => (string) $customer->name, 'phone' => $customer->whatsapp ?: $customer->phone];
        }

        $freelancers = $b->assignments()->whereNotNull('freelancer_id')->with('freelancer')->get()->pluck('freelancer')->filter()->unique('id');
        foreach ($freelancers as $f) {
            $out[] = ['type' => 'freelancer', 'id' => $f->id, 'name' => (string) $f->name, 'phone' => $f->whatsapp];
        }

        $suppliers = $b->items()->whereNotNull('supplier_id')->with('supplier')->get()->pluck('supplier')->filter()->unique('id');
        foreach ($suppliers as $s) {
            $out[] = ['type' => 'supplier', 'id' => $s->id, 'name' => (string) $s->name, 'phone' => $s->whatsapp ?: $s->phone];
        }

        return $out;
    }

    /**
     * W-101 for the kosha and stock lines at the new time (BKG-13 info area): never blocking.
     *
     * @return list<string>
     */
    public static function conflicts(Booking $b, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $timing = ['date' => $start->toDateString(), 'start' => $start->format('Y-m-d H:i:s'), 'end' => $end->format('Y-m-d H:i:s')];
        $out = [];
        $lines = $b->items()->whereIn('line_type', [LineType::Kosha->value, LineType::InventoryItem->value])->whereNotNull('ref_id')->get();
        foreach ($lines as $line) {
            /** @var BookingItem $line */
            $type = $line->line_type instanceof LineType ? $line->line_type->value : (string) $line->line_type;
            $warning = BookingConflicts::warning($type, (int) $line->ref_id, (string) $line->name_snapshot, (int) $line->qty, $timing, [], $b->id);
            if ($warning !== null) {
                $out[] = $warning;
            }
        }

        return $out;
    }

    /** A time in the texts: «26/12/2026 7:30 م», or «بدون موعد». */
    private static function text(?CarbonImmutable $at): string
    {
        return $at ? AmmanTime::dateTime($at) : 'بدون موعد';
    }

    /**
     * The open warehouse tasks: held («معلّقة», no date) when the booking has no date; otherwise the prep task is new and the
     * return task awaiting, both on the new date with the tag «معدّلة» (BR-064). Returns [task, N-18 variant] for each.
     *
     * @return list<array{0: WarehouseTask, 1: string}>
     */
    private static function moveTasks(Booking $fresh, bool $hold): array
    {
        $out = [];
        $tasks = WarehouseTask::query()->where('booking_id', $fresh->id)
            ->whereNotIn('status', [WarehouseTaskStatus::Cancelled->value, WarehouseTaskStatus::Returned->value])->get();
        foreach ($tasks as $task) {
            if ($hold) {
                $task->update(['status' => WarehouseTaskStatus::Suspended, 'due_at' => null]);
                $out[] = [$task, 'task_suspended'];

                continue;
            }
            $prep = $task->type === WarehouseTaskType::Prep;
            $task->update([
                'status' => $prep ? WarehouseTaskStatus::New : WarehouseTaskStatus::Awaiting,
                'due_at' => $prep ? ConfirmationEffects::prepDueAt($fresh) : ConfirmationEffects::returnDueAt($fresh),
                'is_modified' => true,
                'change_summary' => 'الموعد تغيّر',
            ]);
            $out[] = [$task, 'task_changed'];
        }

        return $out;
    }

    /** The open payables of the booking fall due on the new day (the prototype and A-18). */
    private static function moveDueDates(Booking $fresh): void
    {
        $day = ($fresh->starts_at ?? $fresh->delivery_at)?->toDateString();
        if ($day === null) {
            return;
        }
        Payable::query()->where('booking_id', $fresh->id)->where('status', PayableStatus::Due->value)
            ->get()->each(fn (Payable $p) => $p->update(['due_date' => $day]));
    }

    /**
     * N-06 to every party (its text with the dates, or without a date) and N-18 to the warehouse users for each task.
     *
     * @param  list<array{0: WarehouseTask, 1: string}>  $tasks
     */
    private static function notify(int $bookingId, ?CarbonImmutable $previous, ?CarbonImmutable $new, array $tasks): void
    {
        $b = Booking::query()->with('customer')->find($bookingId);
        if (! $b) {
            return;
        }

        $vars = [
            'التاريخ_السابق' => $previous ? AmmanTime::date($previous) : '',
            'التاريخ_الجديد' => $new ? AmmanTime::date($new) : '',
            'الوقت' => $new ? AmmanTime::time($new->format('H:i')) : '',
        ];
        $messenger = app(Messenger::class);
        foreach (self::parties($b) as $party) {
            $messenger->toRecipient($party['type'], $party['id'], $party['phone'], 'N-06', $vars, $b->id, $new ? 'N-06-date' : 'N-06-none');
        }

        $warehouse = User::query()->where('role', Role::WH->value)->where('is_active', true)->get();
        foreach ($tasks as [$task, $variant]) {
            $link = route($task->type === WarehouseTaskType::Prep ? 'wh02' : 'wh03', ['task' => $task->id]);
            Notices::send($warehouse, 'N-18', ['رقم_المهمة' => (string) $task->number, 'ملخص_التغيير' => 'الموعد تغيّر'], $link, $variant);
        }
    }
}
