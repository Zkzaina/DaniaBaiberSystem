<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\CommissionKind;
use App\Enums\CreditDirection;
use App\Enums\LineType;
use App\Enums\PayableStatus;
use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use App\Enums\PointsKind;
use App\Enums\ProductKind;
use App\Enums\Role;
use App\Enums\TransactionStatus;
use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Exceptions\VersionConflict;
use App\Livewire\Bookings\BookingPage;
use App\Messaging\Messenger;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Commission;
use App\Models\CreditEntry;
use App\Models\Customer;
use App\Models\InventoryMovement;
use App\Models\Payable;
use App\Models\PointsEntry;
use App\Models\Product;
use App\Models\User;
use App\Models\WarehouseTask;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * BKG-14 «إلغاء الحجز» (US-041): the one place that cancels a booking and its effects. One transaction under a row lock
 * with the version the window opened (E-905); the effects are written in it and the messages go out after the commit.
 * - The paid money stays with the business: for a customer it becomes a credit line «+» on her credit book (BR-080, the
 *   same transaction as the status change); with no customer it stays as non-refundable revenue (A-13). The revenue
 *   entries themselves are not touched.
 * - A fine she paid stays with the business: it is not in the credit, and points used for it do not come back (the prototype;
 *   Leen, 29-12-2026).
 * - An entry cancelled in FIN-01 after the booking was cancelled was never received: paymentCancelled() takes its money out
 *   of the credit again, once.
 * - The commissions counted for the booking are reversed by a negative line in the current month, at the original rate (BR-150).
 * - The unpaid payables of the booking are cancelled; a partly paid one is kept, as the team decided for BookingTeam (A-29).
 * - The open warehouse tasks are cancelled with N-18 (BR-064).
 * - N-05 goes to the customer, the freelancers and the suppliers. Its text never gives the reason.
 * The loyalty points: a points payment gives its points back, the earned ones stay (US-086-a, A-105). Nothing else here.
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
            if ($b->type === BookingType::Henna) {
                HennaShare::lock((int) $b->created_by);
            }

            $now = CarbonImmutable::now(AmmanTime::ZONE);
            $from = $b->status;
            $rows = [
                Audit::row('الحالة', $from->label(), BookingStatus::Cancelled->label()),
                Audit::row('السبب', Audit::NONE, $reason),
            ];

            // «نقاط الولاء» payments give their points back as points (A-105, US-086-a), so only the rest of the paid money
            // becomes credit (BR-080); without a customer it stays as revenue (A-13)
            $pointPayments = BookingPayment::query()->where('booking_id', $b->id)
                ->where('method', PaymentMethod::LoyaltyPoints->value)
                ->whereHas('transaction', fn ($t) => $t->where('status', '!=', TransactionStatus::Cancelled->value))
                ->orderBy('id')->get();
            $kept = self::keptFines($b);
            $creditFils = self::creditOf($b);

            // money another customer paid from her credit (the booking's customer was changed since) goes back to her
            $others = CreditEntry::query()->where('booking_id', $b->id)->where('direction', CreditDirection::Out->value)
                ->where('customer_id', '!=', (int) $b->customer_id)
                ->whereHas('payment.transaction', fn ($t) => $t->where('status', '!=', TransactionStatus::Cancelled->value))->orderBy('id')->get();
            foreach ($others as $other) {
                $back = min((int) $other->amount_fils - ($kept[$other->payment_id] ?? 0), max(0, $creditFils));
                if ($back <= 0) {
                    continue;
                }
                $creditFils -= $back;
                CreditEntry::create([
                    'customer_id' => $other->customer_id, 'booking_id' => $b->id, 'direction' => CreditDirection::In,
                    'amount_fils' => $back, 'note' => 'إلغاء الحجز '.$b->number, 'created_by' => $actor?->id,
                ]);
                $rows[] = Audit::row('رصيد العميل', Audit::NONE, '+ '.Money::number($back).' د.أ');
            }

            if ($b->customer_id && $creditFils > 0) {
                CreditEntry::create([
                    'customer_id' => $b->customer_id,
                    'booking_id' => $b->id,
                    'direction' => CreditDirection::In,
                    'amount_fils' => $creditFils,
                    'note' => 'إلغاء الحجز '.$b->number,
                    'created_by' => $actor?->id,
                ]);
                $rows[] = Audit::row('رصيد العميل', Audit::NONE, '+ '.Money::number($creditFils).' د.أ');
            }

            if ($pointPayments->isNotEmpty()) {
                foreach ($pointPayments as $p) {   // the points the payment used, exactly (review change, AC-2)
                    // to whoever used them, also when the booking's customer was changed since
                    $owner = PointsEntry::query()->where('payment_id', $p->id)->where('kind', PointsKind::Redeemed->value)->value('customer_id') ?? $b->customer_id;
                    $points = intdiv((int) $p->points_used * ((int) $p->amount_fils - ($kept[$p->id] ?? 0)), max(1, (int) $p->amount_fils));   // none for a fine
                    if ($points <= 0 || ! $owner) {
                        continue;
                    }
                    Customer::query()->whereKey($owner)->lockForUpdate()->first();
                    PointsEntry::create([
                        'customer_id' => $owner,
                        'kind' => PointsKind::ReturnedBooking,
                        'points' => $points,
                        'booking_id' => $b->id,
                        'payment_id' => $p->id,
                        'transaction_id' => $p->transaction_id,
                        'note' => __('loyalty.returned_booking', ['number' => $b->number]),
                        'created_by' => $actor?->id,
                    ]);
                    $rows[] = Audit::row('نقاط الولاء', Audit::NONE, '+'.$points);
                }
            }

            // the commissions: a negative line in the current month for each line of the booking, counted lines and
            // adjustments alike (BR-150, CLAUDE.md «Commission on a cancelled booking»), so the total ends at 0
            Commission::query()->where('booking_id', $b->id)
                ->whereIn('kind', [CommissionKind::Commission->value, CommissionKind::Adjustment->value])
                ->where(fn ($q) => $q->where('amount_fils', '!=', 0)->orWhere('base_fils', '!=', 0))
                ->get()
                ->each(function (Commission $c) use ($b, $now, &$rows) {
                    Commission::create([
                        'user_id' => $c->user_id,
                        'month' => Commissions::openMonth((int) $c->user_id),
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
            self::returnReadyProducts($b, $actor);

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

    /** The money a cancellation turns into credit: what was paid, less the points payments and the fines paid (BKG-14 shows it). */
    public static function creditOf(Booking $b): int
    {
        $points = self::standing($b)->where('method', PaymentMethod::LoyaltyPoints);
        $fines = array_diff_key(self::keptFines($b), $points->keyBy('id')->all());

        return max(0, BookingBalance::paid($b) - (int) $points->sum('amount_fils') - array_sum($fines));
    }

    /**
     * An entry cancelled in FIN-01 after its booking was cancelled: the part of its money the cancellation had put in the
     * credit. Money leaves the credit here; for a «رصيد العميل» payment nothing is written, and RevenueEntries gives back
     * only the rest. $moved is what BookingDifference has just taken for the same payment.
     *
     * @return array{0: int, 1: list<array>} the amount, and its audit rows
     */
    public static function paymentCancelled(BookingPayment $p, int $moved, User $by): array
    {
        $b = $p->booking;
        if ($b?->status !== BookingStatus::Cancelled || $p->method === PaymentMethod::LoyaltyPoints) {
            return [0, []];
        }
        $fromCredit = $p->method === PaymentMethod::CustomerCredit;
        $customer = $fromCredit
            ? (CreditEntry::query()->where('payment_id', $p->id)->where('direction', CreditDirection::Out->value)->value('customer_id') ?? $b->customer_id)
            : $b->customer_id;
        $lines = fn () => CreditEntry::query()->where('booking_id', $b->id)->where('customer_id', $customer)->where('is_difference', false);
        // the cancellation's own lines are the only ones «in» with no payment; what left again is «out» for a payment of money
        $given = (int) $lines()->whereNull('payment_id')->where('direction', CreditDirection::In->value)->sum('amount_fils')
            - (int) $lines()->where('direction', CreditDirection::Out->value)
                ->whereHas('payment', fn ($q) => $q->where('method', '!=', PaymentMethod::CustomerCredit->value))->sum('amount_fils');
        $fils = max(0, min((int) $p->amount_fils - (self::keptFines($b)[$p->id] ?? 0) - $moved, $given));
        if ($fils === 0 || $fromCredit) {
            return [$fils, []];
        }
        CreditEntry::create([
            'customer_id' => $customer, 'booking_id' => $b->id, 'direction' => CreditDirection::Out,
            'amount_fils' => $fils, 'payment_id' => $p->id, 'note' => 'خصم بعد إلغاء دفعة', 'created_by' => $by->id,
        ]);

        return [$fils, [Audit::row('رصيد العميل', Audit::NONE, '− '.Money::format($fils))]];
    }

    /** The payments that stood when the booking was cancelled, or stand now while it is not. */
    private static function standing(Booking $b): Collection
    {
        return BookingPayment::query()->where('booking_id', $b->id)
            ->whereHas('transaction', fn ($t) => $t->where('status', '!=', TransactionStatus::Cancelled->value)
                ->when($b->cancelled_at, fn ($q, $at) => $q->orWhere('cancelled_at', '>=', $at)))
            ->orderBy('id')->get();
    }

    /** What each «غرامة» payment settled of the fines still active: payment id => fils. A cancelled fine keeps nothing. */
    private static function keptFines(Booking $b): array
    {
        $left = BookingBalance::activeFines($b);
        $kept = [];
        foreach (self::standing($b)->where('kind', PaymentKind::Fine) as $p) {
            $kept[$p->id] = min($left, (int) $p->amount_fils);
            $left -= $kept[$p->id];
        }

        return $kept;
    }

    /**
     * A cancelled booking gives its ready products back to stock (A-33, BR-066; an event too, as the prototype does): one
     * «cancel» movement and one audit line each. An imported booking took none.
     * A made-to-order product has no stock to return.
     */
    private static function returnReadyProducts(Booking $b, ?User $actor): void
    {
        if (! in_array($b->type, [BookingType::Sale, BookingType::Event], true) || $b->is_imported) {
            return;
        }
        foreach ($b->items()->where('line_type', LineType::Product->value)->get() as $line) {
            $product = Product::query()->lockForUpdate()->find($line->ref_id);
            if (! $product || $product->kind !== ProductKind::Ready) {
                continue;
            }
            $qty = (int) $line->qty;
            $from = (int) $product->quantity;
            $product->forceFill(['quantity' => $from + $qty])->saveQuietly();
            $product->recordMovement($qty, InventoryMovement::CANCEL, $actor?->id, $b->number);
            Audit::log($b->type === BookingType::Sale ? 'stock_movement' : 'adjust_qty', $product, [Audit::row('الكمية', (string) $from, (string) ($from + $qty)), Audit::row('الحجز', null, $b->number)]);
        }
    }

    /**
     * N-05 to every party («تم إلغاء حجزك...» for the customer, the team text for the team and the suppliers) and N-18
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
            BookingPostponement::tell($party, 'N-05', $vars, $bookingId, 'N-05-team');
        }

        $warehouse = User::query()->where('role', Role::WH->value)->where('is_active', true)->get();
        foreach ($taskList as [$id, $taskNumber, $type]) {
            $link = route($type === WarehouseTaskType::Prep ? 'wh02' : 'wh03', ['task' => $id]);
            Notices::send($warehouse, 'N-18', ['رقم_المهمة' => (string) $taskNumber], $link, 'task_cancelled');
        }
    }
}
