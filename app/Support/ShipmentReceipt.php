<?php

namespace App\Support;

use App\Enums\PurchaseStatus;
use App\Enums\Role;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * What WH-05 «تأكيد الاستلام» writes (BR-065, BR-161; US-059). The screen has locked the purchase and checked that it is
 * still «منتظرة» (ConfirmsWithPhotos), and this runs in that same transaction: every line adds its quantity to its
 * product through Product::receive (one «receipt» movement and the average cost, A-71), the product rows are locked in
 * one fixed order, the shipment becomes «مستلمة», and N-16 goes out after the commit.
 *
 * The keeper never changes a quantity: a difference goes in the note, which N-16 carries.
 */
final class ShipmentReceipt
{
    public static function receive(Purchase $p, User $by): void
    {
        $lines = $p->lines()->get()->sortBy('product_id');

        foreach ($lines as $line) {
            $product = Product::query()->lockForUpdate()->findOrFail($line->product_id);
            $fromQty = (int) $product->quantity;
            $fromAvg = (int) $product->avg_cost_fils;

            $product->receive((int) $line->qty, (int) $line->unit_cost_fils, $by->id, $p->number);

            $product = Product::query()->findOrFail($product->id);
            Audit::log('stock_movement', $product, [
                Audit::row('الكمية', (string) $fromQty, (string) $product->quantity),
                Audit::row('متوسط التكلفة', money($fromAvg), money((int) $product->avg_cost_fils)),
                Audit::row('الشحنة', null, $p->number),
            ]);
        }

        // a plain update, as the cancellation does: the «تأكيد» line below is the only line for the shipment
        $now = CarbonImmutable::now();
        Purchase::query()->whereKey($p->id)->update([
            'status' => PurchaseStatus::Received->value, 'received_at' => $now, 'received_by' => $by->id,
            'version' => DB::raw('version + 1'), 'updated_at' => $now,
        ]);
        Audit::log('confirm_receipt', $p, [Audit::row('الحالة', PurchaseStatus::Awaiting->shipmentLabel(), PurchaseStatus::Received->shipmentLabel())]);

        $note = filled($p->wh_note) ? trim((string) $p->wh_note) : null;
        $vars = ['رقم_الأمر' => $p->number, 'المورد' => $p->supplier->name];
        if ($note !== null) {
            $vars['الملاحظة'] = $note;
        }
        $link = parse_url(route('sup05', $p->id), PHP_URL_PATH);
        $to = self::recipients($p);

        DB::afterCommit(fn () => Notices::send($to, 'N-16', $vars, $link));
    }

    /** N-16 goes to every active manager and to whoever recorded the order, once each (team review, US-059 AC-3). */
    private static function recipients(Purchase $p)
    {
        return User::query()->where('is_active', true)
            ->where(fn ($who) => $who->where('role', Role::AD->value)->orWhere('id', $p->created_by))
            ->get();
    }
}
