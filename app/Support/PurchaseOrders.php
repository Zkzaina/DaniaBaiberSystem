<?php

namespace App\Support;

use App\Enums\PayableStatus;
use App\Enums\PayableType;
use App\Enums\PurchaseStatus;
use App\Enums\Role;
use App\Models\Payable;
use App\Models\Purchase;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * What a purchase order does besides its own row (US-033): the supplier's payable (type purchase, due on the
 * expected date, A-78), the warehouse notices (N-25 on a new order, N-18 on a change or a cancellation, to every
 * active WH user, opening WH-05) and «إلغاء الأمر» (C-601: E-605 unless awaiting, E-602 when paid).
 */
final class PurchaseOrders
{
    /** Where a warehouse notice about the shipment leads: WH-05 («قيد البناء» until US-059). */
    public static function shipmentLink(Purchase $p): string
    {
        return parse_url(route('wh05', $p->id), PHP_URL_PATH);
    }

    /** The supplier's payable of a new order. */
    public static function createPayable(Purchase $p): Payable
    {
        return Payable::create([
            'type' => PayableType::Purchase, 'supplier_id' => $p->supplier_id, 'purchase_id' => $p->id,
            'description' => 'أمر شراء '.$p->number, 'amount_fils' => (int) $p->total_fils, 'paid_fils' => 0,
            'due_date' => $p->expected_date, 'status' => PayableStatus::Due,
        ]);
    }

    /** An edited order: its payable follows the supplier, the total and the expected date. */
    public static function updatePayable(Purchase $p): void
    {
        $pay = Payable::query()->where('purchase_id', $p->id)->where('type', PayableType::Purchase->value)->lockForUpdate()->first();
        if (! $pay) {
            self::createPayable($p);

            return;
        }
        $total = (int) $p->total_fils;
        $paid = (int) $pay->paid_fils;
        $pay->fill([
            'supplier_id' => $p->supplier_id, 'description' => 'أمر شراء '.$p->number, 'amount_fils' => $total,
            'due_date' => $p->expected_date, 'status' => $total > 0 && $paid >= $total ? PayableStatus::Paid : PayableStatus::Due,
        ]);
        if ($pay->isDirty()) {
            $pay->version = (int) $pay->version + 1;
            $pay->save();
        }
    }

    /** N-25 to every warehouse keeper: supplier, expected date and number of lines, never prices (BR-161). */
    public static function notifyNew(Purchase $p): void
    {
        Notices::send(self::warehouse(), 'N-25', [
            'المورد' => $p->supplier->name,
            'التاريخ' => AmmanTime::date($p->expected_date),
            'العدد' => $p->lines()->count(),
        ], self::shipmentLink($p));
    }

    /** N-18 when the supplier, the expected date or the lines changed (prototype; temporary text, gaps log). */
    public static function notifyChanged(Purchase $p, array $what): void
    {
        if ($what !== []) {
            Notices::send(self::warehouse(), 'N-18', ['رقم_الأمر' => $p->number, 'ما تغيّر' => implode('، ', $what)], self::shipmentLink($p), 'shipment_changed');
        }
    }

    /**
     * SUP-04 «إلغاء الأمر» after C-601: the order, its shipment and its unpaid payable are cancelled, with a «إلغاء»
     * line and N-18 to the warehouse. Returns the message code of a refusal (E-904, E-605, E-602), or null.
     */
    public static function cancel(int $purchaseId, User $by): ?string
    {
        return DB::transaction(function () use ($purchaseId, $by) {
            $p = Purchase::query()->lockForUpdate()->find($purchaseId);
            if (! $p) {
                return 'E-904';
            }
            if ($p->status !== PurchaseStatus::Awaiting) {
                return 'E-605';
            }
            $pay = Payable::query()->where('purchase_id', $p->id)->where('type', PayableType::Purchase->value)->lockForUpdate()->first();
            if ($pay && (int) $pay->paid_fils > 0) {
                return 'E-602';
            }

            $now = CarbonImmutable::now();
            // a plain update: the «إلغاء» line below is the only audit line (SUP-04 «سجل التدقيق: إلغاء»)
            Purchase::query()->whereKey($p->id)->update([
                'status' => PurchaseStatus::Cancelled->value, 'cancelled_at' => $now, 'cancelled_by' => $by->id,
                'version' => DB::raw('version + 1'), 'updated_at' => $now,
            ]);
            $pay?->update([
                'status' => PayableStatus::Cancelled, 'cancel_reason' => 'إلغاء أمر الشراء', 'cancelled_by' => $by->id,
                'cancelled_at' => $now, 'version' => (int) $pay->version + 1,
            ]);
            Audit::log('cancel', $p, [Audit::row('الحالة', PurchaseStatus::Awaiting->label(), PurchaseStatus::Cancelled->label())]);

            $number = $p->number;
            $link = self::shipmentLink($p);
            DB::afterCommit(fn () => Notices::send(self::warehouse(), 'N-18', ['رقم_الأمر' => $number], $link, 'shipment_cancelled'));

            return null;
        });
    }

    private static function warehouse()
    {
        return User::query()->where('role', Role::WH->value)->where('is_active', true)->get();
    }
}
