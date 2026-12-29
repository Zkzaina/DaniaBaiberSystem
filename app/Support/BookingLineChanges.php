<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\LineType;
use App\Enums\PayableStatus;
use App\Enums\ProductKind;
use App\Messaging\Messenger;
use App\Models\Booking;
use App\Models\BookingExternalPayment;
use App\Models\BookingItem;
use App\Models\InventoryMovement;
use App\Models\Payable;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * US-087: what changing the lines of a confirmed booking moves (BKG-03, BKG-05 and BKG-06 in edit mode), as the prototype's
 * B.recipients and B.applyEdit. BookingChanges calls it, in the same order: plan() before anything is written, apply() inside
 * the save's transaction, notifySuppliers() after the commit.
 *
 * - Supplier items: a new one sends N-10 and makes its payable; a changed quantity, name or time sends N-11; a removed one
 *   sends N-11 with the cancellation text. A line given to another supplier is a removal for one and a new item for the other.
 *   A new cost alone sends nothing, as in the prototype.
 * - Payables (supplier items and external payments): an unpaid one follows its line, and is cancelled with it. What was paid
 *   stays: a partly paid payable is kept when its line goes, and never drops below what was paid (Zeina, 24-12-2026).
 * - Ready products: the stock moves by the difference (A-51), E-109 when it is not enough. An imported booking never took any.
 */
final class BookingLineChanges
{
    /** payables.cancel_reason of a line that left the booking. */
    private const REMOVED = 'حذف البند من الحجز';

    /**
     * @param  list<array<string, mixed>>  $rows  the rows of the form (BookingLines)
     * @return array{rows: list<array<string, mixed>>, audit: list<array>, before: array<int, array>, payments: array<int, array>, suppliers: array<int, array{added: bool, kept: bool, changes: list<string>, removed: list<string>}>}
     */
    public static function plan(Booking $saved, array $rows): array
    {
        $before = $saved->items()->get()->keyBy('id')->map(fn (BookingItem $i) => [
            'type' => $i->line_type->value, 'ref' => (int) $i->ref_id, 'supplier' => (int) $i->supplier_id, 'name' => $i->name_snapshot,
            'qty' => (int) $i->qty, 'payable' => $i->payable_id, 'pickup' => $i->supplier_receive_at?->format('Y-m-d H:i'),
            'back' => $i->supplier_return_at?->format('Y-m-d H:i'),
        ])->all();

        $suppliers = [];
        $of = function (int $id) use (&$suppliers): void {
            $suppliers[$id] ??= ['added' => false, 'kept' => false, 'changes' => [], 'removed' => []];
        };
        $stay = [];
        foreach ($rows as $r) {
            if ($r['type'] !== LineType::ExternalItem->value) {
                continue;
            }
            $of($to = (int) ($r['supplier'] ?? 0));
            $old = $before[$r['id'] ?? 0] ?? null;
            if ($old === null || $old['supplier'] !== $to) {
                $suppliers[$to]['added'] = true;

                continue;
            }
            $stay[] = (int) $r['id'];
            $suppliers[$to]['kept'] = true;
            if (($change = self::itemChange($old, $r)) !== null) {
                $suppliers[$to]['changes'][] = $change;
            }
        }
        foreach ($before as $id => $old) {
            if ($old['type'] === LineType::ExternalItem->value && ! in_array($id, $stay, true)) {
                $of($old['supplier']);
                $suppliers[$old['supplier']]['removed'][] = $old['name'];
            }
        }
        unset($suppliers[0]);

        return [
            'rows' => $rows,
            'audit' => BookingLines::changes($saved, $rows),
            'before' => $before,
            'payments' => $saved->externalPayments()->get()->keyBy('id')->map(fn ($p) => ['payable' => $p->payable_id])->all(),
            'suppliers' => $suppliers,
        ];
    }

    /**
     * What each supplier is told, for C-113 and for the sending. $general is a change of the booking that reaches its suppliers
     * (a new event type, a new date of a rental): one N-11 says it together with the changes of his items.
     *
     * @return list<array{type: string, id: int, name: string, phone: ?string, roles: string, send: string, summary: string, items: string}>
     */
    public static function recipients(array $plan, ?string $general): array
    {
        $out = [];
        $names = Supplier::withTrashed()->findMany(array_keys($plan['suppliers']))->keyBy('id');
        foreach ($plan['suppliers'] as $id => $s) {
            if (! ($supplier = $names->get($id))) {
                continue;
            }
            $to = ['type' => 'supplier', 'id' => $id, 'name' => (string) $supplier->name, 'phone' => $supplier->whatsapp ?: $supplier->phone, 'roles' => '', 'summary' => '', 'items' => ''];
            if ($s['added']) {
                $out[] = [...$to, 'send' => 'N-10'];
            }
            $changes = [...($s['kept'] && $general !== null ? [$general] : []), ...$s['changes']];
            if ($changes !== []) {
                $out[] = [...$to, 'send' => 'N-11', 'summary' => implode('، ', $changes)];
            }
            if ($s['removed'] !== []) {
                $out[] = [...$to, 'send' => 'N-11-removed', 'items' => implode('، ', $s['removed'])];
            }
        }

        return $out;
    }

    /** N-10 for the new items of a supplier, after the commit: the same message as on the confirmation. */
    public static function sendNew(Booking $b, array $plan, int $supplierId): void
    {
        $ids = $b->items()->where('line_type', LineType::ExternalItem->value)->where('supplier_id', $supplierId)->pluck('id')
            ->filter(fn (int $id) => ($plan['before'][$id]['supplier'] ?? null) !== $supplierId)->values()->all();
        if ($ids !== []) {
            ConfirmationEffects::sendSuppliers($b, [$supplierId => $ids]);
        }
    }

    /** N-11 with the cancellation text (FSD §8). */
    public static function sendRemoved(Booking $b, array $to): void
    {
        app(Messenger::class)->toRecipient('supplier', $to['id'], $to['phone'], 'N-11', [
            'الأصناف' => $to['items'], 'التاريخ' => $b->event_date ? AmmanTime::date($b->event_date) : '',
        ], $b->id, 'N-11-removed');
    }

    /** «كراسي × 10: الكمية من 5 إلى 10، الإرجاع من … إلى …», or null when his item is the same. */
    private static function itemChange(array $old, array $r): ?string
    {
        $parts = [];
        if ($old['name'] !== $r['name']) {
            $parts[] = 'الصنف من «'.$old['name'].'» إلى «'.$r['name'].'»';
        }
        if ($old['qty'] !== (int) $r['qty']) {
            $parts[] = 'الكمية من '.$old['qty'].' إلى '.(int) $r['qty'];
        }
        foreach (['pickup' => 'الاستلام', 'back' => 'الإرجاع'] as $key => $label) {
            if ($old[$key] !== ($r[$key] ?? null)) {
                $at = fn (?string $m) => $m ? AmmanTime::dateTime(CarbonImmutable::parse($m, AmmanTime::ZONE)) : '—';
                $parts[] = $label.' من '.$at($old[$key]).' إلى '.$at($r[$key] ?? null);
            }
        }

        return $parts === [] ? null : $r['name'].' × '.(int) $r['qty'].': '.implode('، ', $parts);
    }

    /* ---------- stock (A-51) ---------- */

    /**
     * The ready products a saved booking already holds, as «product:5» => 3. They come back to her while she changes
     * its lines, so they count as available in BKG-08 (E-109).
     *
     * @return array<string, int>
     */
    public static function held(?Booking $b): array
    {
        if (! $b || in_array($b->status, [BookingStatus::Draft, BookingStatus::Cancelled], true)
            || ! in_array($b->type, [BookingType::Event, BookingType::Sale], true)) {
            return [];
        }

        return $b->items()->where('line_type', LineType::Product->value)
            ->whereIn('ref_id', Product::withTrashed()->where('kind', ProductKind::Ready->value)->select('id'))
            ->groupBy('ref_id')->selectRaw('ref_id, SUM(qty) AS q')->toBase()->get()
            ->mapWithKeys(fn ($row) => [LineType::Product->value.':'.$row->ref_id => (int) $row->q])->all();
    }

    /**
     * Before the save, inside its transaction: locks the products that change and refuses with E-109 when one is not enough.
     *
     * @return array<int, int> product id => what leaves the stock (a minus comes back to it)
     */
    public static function reserve(Booking $b, array $rows): array
    {
        if ($b->is_imported || ! in_array($b->type, [BookingType::Event, BookingType::Sale], true)) {
            return [];
        }
        $before = self::held($b);
        $after = BookingLines::heldElsewhere($rows);
        $out = [];
        $ids = collect(array_keys($before + $after))->filter(fn (string $key) => str_starts_with($key, LineType::Product->value.':'))
            ->map(fn (string $key) => (int) explode(':', $key)[1])->unique()->sort();
        foreach (Product::withTrashed()->whereKey($ids->all())->where('kind', ProductKind::Ready->value)->orderBy('id')->lockForUpdate()->get() as $product) {
            $key = LineType::Product->value.':'.$product->id;
            $held = $before[$key] ?? 0;
            $more = ($after[$key] ?? 0) - $held;
            if ($more > max(0, (int) $product->quantity)) {
                throw new Refusal(['E-109', ['المنتج' => $product->name, 'المتوفر' => max(0, (int) $product->quantity) + $held]]);
            }
            if ($more !== 0) {
                $out[$product->id] = $more;
            }
        }

        return $out;
    }

    private static function moveStock(Booking $b, array $stock, ?User $actor): void
    {
        foreach ($stock as $id => $more) {
            $product = Product::withTrashed()->lockForUpdate()->findOrFail($id);
            $from = (int) $product->quantity;
            $product->forceFill(['quantity' => $from - $more])->saveQuietly();
            $product->recordMovement(-$more, $more > 0 ? InventoryMovement::SALE : InventoryMovement::CANCEL, $actor?->id, $b->number);
            Audit::log($b->type === BookingType::Sale ? 'stock_movement' : 'adjust_qty', $product,
                [Audit::row('الكمية', (string) $from, (string) ($from - $more)), Audit::row('الحجز', null, $b->number)], $actor);
        }
    }

    /** A new product line takes the average cost of now; more of a saved one adds its own, and fewer keep their share (BR-161). */
    private static function keepCosts(Booking $b, array $before): void
    {
        if ($b->is_imported) {
            return;
        }
        foreach ($b->items()->where('line_type', LineType::Product->value)->get() as $line) {
            $old = $before[$line->id] ?? null;
            $qty = (int) $line->qty;
            if ($old !== null && $old['qty'] === $qty) {
                continue;
            }
            $now = (int) Product::withTrashed()->whereKey($line->ref_id)->value('avg_cost_fils');
            if ($old === null || $line->cost_fils === null) {
                $cost = $now * $qty;
                ConfirmationEffects::startMadeToOrder($line);
            } else {
                $cost = $qty > $old['qty'] ? (int) $line->cost_fils + $now * ($qty - $old['qty']) : (int) round((int) $line->cost_fils * $qty / $old['qty']);
            }
            $line->forceFill(['cost_fils' => $cost])->saveQuietly();
        }
    }

    /* ---------- the save ---------- */

    /** After the booking's own columns, inside the same transaction. $stock is what reserve() answered. */
    public static function apply(Booking $b, array $plan, array $stock, User $actor): void
    {
        BookingLines::syncDraft($b, $plan['rows'], $actor, log: false);   // its rows are in the booking's own «تعديل» line
        self::moveStock($b, $stock, $actor);
        self::keepCosts($b, $plan['before']);
        self::syncPayables($b, $plan, $actor);
    }

    private static function syncPayables(Booking $b, array $plan, User $actor): void
    {
        $lines = $b->items()->get()->keyBy('id');
        foreach ($plan['before'] as $id => $old) {
            if (! $old['payable']) {
                continue;
            }
            $line = $lines->get($id);
            if ($line && (int) $line->supplier_id === $old['supplier']) {
                self::follow($line, (int) $line->cost_fils * max(1, (int) $line->qty), $line->name_snapshot.' × '.$line->qty, $actor);
            } else {
                self::release((int) $old['payable'], $actor);
                $line?->forceFill(['payable_id' => null])->saveQuietly();   // the new supplier gets his own
            }
        }
        $payments = $b->externalPayments()->get()->keyBy('id');
        foreach ($plan['payments'] as $id => $old) {
            if ($old['payable'] && ($p = $payments->get($id))) {
                self::follow($p, (int) $p->amount_fils, $p->payee ? $p->name.' — '.$p->payee : $p->name, $actor);
            } elseif ($old['payable']) {
                self::release((int) $old['payable'], $actor);
            }
        }

        ConfirmationEffects::supplierPayables($b, $b->items()->get());   // the new ones only
        ConfirmationEffects::externalPayables($b);
    }

    /** The payable of a line takes its new cost, but never less than what was paid. One she cancelled in FIN-02 stays cancelled. */
    private static function follow(BookingItem|BookingExternalPayment $line, int $amount, string $text, User $actor): void
    {
        $p = Payable::query()->lockForUpdate()->find($line->payable_id);
        if (! $p || $p->status === PayableStatus::Cancelled) {
            return;
        }
        $paid = (int) $p->paid_fils;
        if ($amount === 0 && $paid === 0) {
            self::release($p->id, $actor);
            $line->forceFill(['payable_id' => null])->saveQuietly();

            return;
        }
        $amount = max($amount, $paid);
        $p->fill(['description' => $text, 'amount_fils' => $amount, 'status' => $paid >= $amount ? PayableStatus::Paid : PayableStatus::Due]);
        if ($p->isDirty()) {
            $p->save();
        }
    }

    private static function release(int $payableId, User $actor): void
    {
        $p = Payable::query()->lockForUpdate()->find($payableId);
        if ($p && $p->status !== PayableStatus::Cancelled && (int) $p->paid_fils === 0) {
            $p->update(['status' => PayableStatus::Cancelled, 'cancel_reason' => self::REMOVED, 'cancelled_by' => $actor->id, 'cancelled_at' => now()]);
        }
    }

    /** A new date of the booking: what is still owed whole for it is due on the new day (B.syncPayables). */
    public static function moveDueDates(Booking $b): void
    {
        $due = ($b->type === BookingType::Rental ? $b->delivery_at : null) ?? $b->event_date;
        if ($due) {
            Payable::query()->where('booking_id', $b->id)->where('status', PayableStatus::Due->value)->where('paid_fils', 0)
                ->update(['due_date' => CarbonImmutable::parse($due)->toDateString(), 'version' => DB::raw('version + 1')]);
        }
    }
}
