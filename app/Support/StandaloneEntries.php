<?php

namespace App\Support;

use App\Enums\PayableStatus;
use App\Enums\PayableType;
use App\Enums\PaymentMethod;
use App\Enums\TransactionDirection;
use App\Enums\TransactionStatus;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\CashClosing;
use App\Models\Payable;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * FIN-03 «حركة مستقلة» (US-067; BR-092, BR-090, A-65, A-67, UC-21 review).
 *
 * An income is a revenue entry «بانتظار التأكيد» (kind standalone, FIN-01 confirms it). An expense is a payable:
 * «مدفوع الآن» pays it at once through PayablePayments::recordMany (the box, the day and the payment rules are
 * the same as FIN-02's) and is marked paid_directly, so «إلغاء الحركة» can cancel it; «مستحق» is a due payable
 * with no transaction. An expense linked to a booking is an external payment (A-67), so it counts in the booking's
 * costs; a standalone one is type standalone.
 *
 * The rules that need locked rows (E-401, E-116, E-904) are checked here, inside one transaction: a refusal rolls
 * back everything written before it (the payable of a paid-now expense included).
 */
final class StandaloneEntries
{
    /** transactions.kind of a standalone income (plain text; FIN-01 shows KIND_LABEL). */
    public const KIND = 'standalone';

    public const KIND_LABEL = 'إيراد مستقل';

    /** The methods an entry can use (FSD field 7): only the boxes. */
    public const METHODS = [PaymentMethod::Cash, PaymentMethod::Cliq, PaymentMethod::Bank];

    /**
     * The description and the note are kept in one text, since neither table has a note column.
     */
    public static function text(string $description, ?string $note): string
    {
        $description = trim($description);
        $note = trim((string) $note);

        return $note === '' ? $description : $description.' — '.$note;
    }

    /**
     * @param  array{direction: string, description: string, amount: int, booking_id: ?int, status: string, due_date: ?CarbonImmutable, method: ?string, branch: ?int, at: ?CarbonImmutable, note: ?string}  $d
     * @return array{0: string, 1: array<string, string>}|null the refusal as [code, vars], or null when saved
     */
    public static function save(array $d, User $by): ?array
    {
        try {
            DB::transaction(function () use ($d, $by) {
                $booking = null;
                if ($d['booking_id'] !== null) {
                    $booking = Booking::query()->find($d['booking_id']);
                    if (! $booking) {
                        throw new Refusal(['E-904', []]);
                    }
                }

                $text = self::text($d['description'], $d['note']);

                if ($d['direction'] === 'in') {
                    self::income($d, $text, $booking, $by);

                    return;
                }
                self::expense($d, $text, $booking, $by);
            });

            return null;
        } catch (Refusal $e) {
            return $e->refusal;
        }
    }

    /** «إيراد مستقل»: a pending revenue entry on the box, with the booking it belongs to (if any). */
    private static function income(array $d, string $text, ?Booking $booking, User $by): void
    {
        $branch = Branch::query()->find($d['branch']);
        if (! $branch) {
            throw new Refusal(['E-001', []]);
        }
        if (CashClosing::lockDay($branch->id, $d['at'])) {
            throw new Refusal(['E-401', ['الفرع' => $branch->name]]);
        }

        $tx = Transaction::create([
            'number' => TransactionNumbers::next($d['at']),
            'direction' => TransactionDirection::In,
            'kind' => self::KIND,
            'method' => PaymentMethod::from($d['method']),
            'amount_fils' => $d['amount'],
            'branch_id' => $branch->id,
            'tx_at' => $d['at'],
            'box_date' => $d['at']->startOfDay(),
            'booking_id' => $booking?->id,
            'description' => $text,
            'status' => TransactionStatus::Pending,
            'created_by' => $by->id,
        ]);

        Audit::log(Audit::CREATE, $tx, self::lines($d, $text, $booking, $branch->name), $by);
    }

    /** «مصروف مستقل» or an expense of a booking: a payable, paid now (with its payment) or due. */
    private static function expense(array $d, string $text, ?Booking $booking, User $by): void
    {
        $paidNow = $d['status'] === 'paid';

        $payable = Payable::create([
            'type' => $booking ? PayableType::ExternalPayment : PayableType::Standalone,
            'booking_id' => $booking?->id,
            'description' => $text,
            'amount_fils' => $d['amount'],
            'paid_fils' => 0,
            'due_date' => $paidNow ? $d['at']->startOfDay() : $d['due_date'],
            'status' => PayableStatus::Due,
            'paid_directly' => $paidNow,
        ]);

        Audit::log(Audit::CREATE, $payable, self::lines($d, $text, $booking, null), $by);

        if ($paidNow) {
            $refused = PayablePayments::recordMany([[
                'payable' => $payable->id,
                'amount' => $d['amount'],
                'version' => null,
                'method' => $d['method'],
                'branch' => $d['branch'],
                'paid_at' => $d['at'],
                'paid_by' => $by->id,
                'note' => null,
            ]], $by);

            if ($refused) {
                throw new Refusal($refused);
            }
        }
    }

    /** The «إنشاء» lines of the entry (FSD §7.5), each value as the screen shows it. */
    private static function lines(array $d, string $text, ?Booking $booking, ?string $branchName): array
    {
        $income = $d['direction'] === 'in';
        $paidNow = $income || $d['status'] === 'paid';

        return array_values(array_filter([
            Audit::row('الاتجاه', null, $income ? 'إيراد' : 'مصروف'),
            Audit::row('البيان', null, $text),
            Audit::row('المبلغ', null, Money::format($d['amount'])),
            Audit::row('الحجز', null, $booking?->number),
            Audit::row('الحالة', null, $income ? 'بانتظار التأكيد' : ($paidNow ? 'مدفوع الآن' : 'مستحق')),
            $paidNow ? Audit::row('الطريقة', null, PaymentMethod::from($d['method'])->label()) : null,
            $branchName !== null ? Audit::row('الصندوق', null, $branchName) : null,
            $paidNow ? Audit::row('تاريخ ووقت الحركة', null, AmmanTime::dateTime($d['at'])) : null,
            ! $paidNow ? Audit::row('تاريخ الاستحقاق', null, AmmanTime::date($d['due_date'])) : null,
        ]));
    }
}
