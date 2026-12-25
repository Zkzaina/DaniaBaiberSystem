<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\CommissionKind;
use App\Enums\CreditDirection;
use App\Enums\PayableStatus;
use App\Enums\Role;
use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Exceptions\VersionConflict;
use App\Livewire\Bookings\BookingPage;
use App\Messaging\Messenger;
use App\Models\Booking;
use App\Models\Commission;
use App\Models\CreditEntry;
use App\Models\Payable;
use App\Models\User;
use App\Models\WarehouseTask;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * BKG-14 «إلغاء الحجز» (US-041): the one place that cancels a booking and its effects. One transaction under a row lock
 * with the version the window opened (E-905); the effects are written in it and the messages go out after the commit.
 * - The paid money stays with the business: for a customer it becomes a credit line «+» on her credit book (BR-080, the
 *   same transaction as the status change); with no customer it stays as non-refundable revenue (A-13). The revenue
 *   entries themselves are not touched.
 * - The commissions counted for the booking are reversed by a negative line in the current month, at the original rate (BR-150).
 * - The unpaid payables of the booking are cancelled; a partly paid one is kept, as the team decided for BookingTeam (A-29).
 * - The open warehouse tasks are cancelled with N-18 (BR-064).
 * - N-05 goes to the customer, the freelancers and the suppliers. Its text never gives the reason.
 * Products of a sale return to stock with US-047 (A-33), and the points with US-086; neither is here.
 */
final class BookingCancellation
{
    /**
     * @return bool false when nothing was saved (the booking is not confirmed or postponed any more)
     *
     * @throws VersionConflict E-905 when someone saved the booking after the window opened
     */
    public static function cancel(Booking $booking, int $openedVersion, string $reason, ?User $actor): bool
    {
        $reason = trim($reason);

        return DB::transaction(function () use ($booking, $openedVersion, $reason, $actor) {
            $b = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ((int) $b->version !== $openedVersion) {
                throw new VersionConflict;
            }
            if (! BookingPage::can($b, 'cancel')) {
                return false;
            }

            $now = CarbonImmutable::now(AmmanTime::ZONE);
            $from = $b->status;
            $rows = [
                Audit::row('الحالة', $from->label(), BookingStatus::Cancelled->label()),
                Audit::row('السبب', Audit::NONE, $reason),
            ];

            // the paid money: a customer's credit (BR-080); without a customer it stays as revenue (A-13)
            $paid = BookingBalance::paid($b);

            if ($b->customer_id && $paid > 0) {
                CreditEntry::create([
                    'customer_id' => $b->customer_id,
                    'booking_id' => $b->id,
                    'direction' => CreditDirection::In,
                    'amount_fils' => $paid,
                    'note' => 'إلغاء الحجز '.$b->number,
                    'created_by' => $actor?->id,
                ]);
                $rows[] = Audit::row('رصيد العميل', Audit::NONE, '+ '.Money::number($paid).' د.أ');

            }

            // the commissions: a negative line in the current month for each counted line (BR-150)
            $month = $now->format('Y-m');
            Commission::query()->where('booking_id', $b->id)->where('amount_fils', '>', 0)->get()
                ->each(function (Commission $c) use ($b, $month, $now, &$rows) {
                    Commission::create([
                        'user_id' => $c->user_id,
                        'month' => $month,
                        'kind' => CommissionKind::Adjustment,
                        'booking_id' => $b->id,
                        'source_date' => $now->toDateString(),
                        'base_fils' => -(int) $c->base_fils,
                        'rate' => (int) $c->rate,
                        'amount_fils' => -(int) $c->amount_fils,
                    ]);
                    $rows[] = Audit::row('عمولة '.$c->month, Money::number((int) $c->amount_fils).' د.أ', 'عكس العمولة');
                });

            // the unpaid payables stop (A-29); a partly paid one stays
            Payable::query()->where('booking_id', $b->id)->where('status', PayableStatus::Due->value)->where('paid_fils', 0)->get()
                ->each(function (Payable $p) use ($actor, $now, &$rows) {
                    $p->update([
                        'status' => PayableStatus::Cancelled,
                        'cancel_reason' => 'إلغاء الحجز',
                        'cancelled_by' => $actor?->id,
                        'cancelled_at' => $now,
                    ]);
                    $rows[] = Audit::row('مستحق #'.$p->id, Money::number((int) $p->amount_fils).' د.أ', PayableStatus::Cancelled->value);
                });

            // the open warehouse tasks (BR-064): cancelled, N-18 after the commit
            $tasks = WarehouseTask::query()->where('booking_id', $b->id)
                ->whereNotIn('status', [WarehouseTaskStatus::Cancelled->value, WarehouseTaskStatus::Returned->value])->get();
            foreach ($tasks as $task) {
                $task->update(['status' => WarehouseTaskStatus::Cancelled]);
            }

            $start = BookingPostponement::current($b)[0] ?? ($b->postponed_from ? CarbonImmutable::instance($b->postponed_from) : null);
            $recipients = BookingPostponement::parties($b);

            Booking::query()->whereKey($b->id)->update([
                'status' => BookingStatus::Cancelled->value,
                'cancel_reason' => mb_substr($reason, 0, 255),
                'cancelled_by' => $actor?->id,
                'cancelled_at' => $now,
                'version' => $b->version + 1,
                'updated_at' => $now,
            ]);

            Audit::log('cancel', $b, $rows, $actor);

            // a cancelled henna drawing leaves its day's total: the share is recalculated at once (BR-151, AC-4 of US-045)
            if ($b->type === BookingType::Henna && $b->event_date) {
                HennaShare::refresh((int) $b->created_by, $b->event_date->toDateString());
            }

            $bookingId = $b->id;
            $number = (string) $b->number;
            $customerId = $b->customer_id;
            $taskList = $tasks->map(fn (WarehouseTask $t) => [$t->id, $t->number, $t->type])->all();
            DB::afterCommit(fn () => self::notify($bookingId, $number, $start, $recipients, $customerId, $taskList));

            return true;
        });
    }

    /**
     * N-05 to every party («تم إلغاء حجزك...» for the customer, the team text for freelancers and suppliers) and N-18
     * («أُلغيت مهمة») to the warehouse users for each cancelled task.
     *
     * @param  list<array{type: string, id: int, name: string, phone: ?string}>  $recipients
     * @param  list<array{0: int, 1: string, 2: WarehouseTaskType}>  $taskList
     */
    private static function notify(int $bookingId, string $number, ?CarbonImmutable $start, array $recipients, ?int $customerId, array $taskList): void
    {
        $messenger = app(Messenger::class);
        $date = $start ? AmmanTime::date($start) : '';
        $balance = $customerId ? Money::number(PaymentRecorder::creditOf($customerId)) : '';

        foreach ($recipients as $party) {
            if ($party['type'] === 'customer') {
                $vars = ['رقم_الحجز' => $number, 'التاريخ' => $date, 'الرصيد' => $balance];
                $messenger->toRecipient('customer', $party['id'], $party['phone'], 'N-05', $vars, $bookingId, 'N-05');

                continue;
            }
            $vars = ['التاريخ' => $date, 'الوقت' => $start ? AmmanTime::time($start->format('H:i')) : ''];
            $messenger->toRecipient($party['type'], $party['id'], $party['phone'], 'N-05', $vars, $bookingId, 'N-05-team');
        }

        $warehouse = User::query()->where('role', Role::WH->value)->where('is_active', true)->get();
        foreach ($taskList as [$id, $taskNumber, $type]) {
            $link = route($type === WarehouseTaskType::Prep ? 'wh02' : 'wh03', ['task' => $id]);
            Notices::send($warehouse, 'N-18', ['رقم_المهمة' => (string) $taskNumber], $link, 'task_cancelled');
        }
    }
}
