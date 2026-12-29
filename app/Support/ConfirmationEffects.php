<?php

namespace App\Support;

use App\Enums\BookingType;
use App\Enums\CommissionKind;
use App\Enums\LineType;
use App\Enums\PayableStatus;
use App\Enums\PayableType;
use App\Enums\ProductKind;
use App\Enums\ProductStatus;
use App\Enums\Role;
use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Messaging\Messenger;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Commission;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Kosha;
use App\Models\Payable;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Models\WarehouseTask;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * «آثار التأكيد» (FSD 6.1.1, US-036b), run by BookingConfirmation::confirm() inside the transaction that confirms
 * the booking, so «حفظ وتأكيد» (BKG-03) and a draft's first payment (BKG-10) get the same effects:
 * - warehouse: one prep and one return task for the lines located in «المستودع», and N-17 to every warehouse user (BR-061);
 * - ready products of an event booking taken out of stock, with a «sale» movement and an audit line (A-51);
 * - payables «مستحق» for the external stock cost of each supplier line (BR-127);
 * - the contract terms of this moment, kept for every later print (team decision 2, US-052);
 * - one commission line for the creator when she is a staff member and the booking is an event (BR-150);
 * - N-01 to the customer and N-10 to each supplier, queued after the commit.
 * The team (US-037-a): a payable per amount and N-02/N-27 to each person, through BookingTeam::announceAll().
 * The external payments (US-034-d): one payable «مدفوع خارجي» per payment, due on the event day (review change, prototype makePayables).
 */
final class ConfirmationEffects
{
    public static function apply(Booking $b, ?User $actor = null): void
    {
        $now = CarbonImmutable::now(AmmanTime::ZONE);
        $lines = $b->items()->get();

        ContractTerms::keep($b);   // US-052: an imported booking too

        // The team: a payable for each amount and N-02/N-27 to each person, but no message for an imported booking.
        BookingTeam::announceAll($b, ! $b->is_imported);

        // An imported booking (US-015-b, A-91) gets its tasks and payables only: no N-17 (team decision 16), no
        // stock taken (the prototype), no commission (review change, US-081) and no message.
        if ($b->is_imported) {
            self::warehouseTasks($b, $lines, notify: false);
            self::supplierPayables($b, $lines);
            self::externalPayables($b);

            return;
        }

        self::warehouseTasks($b, $lines);
        if (in_array($b->type, [BookingType::Event, BookingType::Sale], true)) {
            self::takeReadyProducts($b, $lines, $actor);
        }
        $suppliers = self::supplierPayables($b, $lines);
        self::externalPayables($b);
        self::commission($b, $now);

        // the messages leave only once the booking, its payment and its records are saved
        $bookingId = $b->id;
        DB::afterCommit(function () use ($bookingId, $suppliers) {
            $booking = Booking::query()->with(['customer', 'branch', 'eventType', 'responsible'])->find($bookingId);
            if ($booking) {
                self::sendCustomer($booking);
                self::sendSuppliers($booking, $suppliers);
            }
        });
    }

    /* ---------- warehouse (BR-061) ---------- */

    /** The prep task is due the day before the event, or before the rental hand-over (team decision 6). */
    public static function prepDueAt(Booking $b): ?CarbonImmutable
    {
        $start = $b->type === BookingType::Rental ? $b->delivery_at : ($b->starts_at ?? $b->event_date);

        return $start ? CarbonImmutable::parse($start)->subDay() : null;
    }

    /** The return task is due at the end of the event, or at the rental's return (FSD 6.7.1). */
    public static function returnDueAt(Booking $b): ?CarbonImmutable
    {
        $end = $b->type === BookingType::Rental ? $b->return_at : ($b->ends_at ?? $b->starts_at ?? $b->event_date);

        return $end ? CarbonImmutable::parse($end) : null;
    }

    /**
     * The stock items and koshas located in «المستودع». Products are sold: they are never prepared as a loan nor returned
     * (prototype B.whLines).
     *
     * @return list<array{type: class-string, id: int, qty: int}>
     */
    public static function warehouseLines(Collection $lines): array
    {
        $models = [LineType::InventoryItem->value => InventoryItem::class,
            LineType::Kosha->value => Kosha::class];   // koshas: US-054 (US-024 AC-4, A-68)
        $out = [];
        foreach ($lines as $line) {
            $class = $models[$line->line_type instanceof LineType ? $line->line_type->value : $line->line_type] ?? null;
            if (! $class || ! $line->ref_id) {
                continue;
            }
            $item = $class::query()->with('location')->find($line->ref_id);
            if ($item && $item->location && $item->location->branch_id === null) {
                $out[] = ['type' => $class, 'id' => (int) $item->id, 'qty' => (int) $line->qty];
            }
        }

        return $out;
    }

    /** Both tasks of a booking that has none (or only cancelled ones). WarehouseTaskChanges calls it for a first item added later (US-056). */
    public static function warehouseTasks(Booking $b, Collection $lines, bool $notify = true): void
    {
        $items = self::warehouseLines($lines);
        if (! $items || $b->warehouseTasks()->where('status', '!=', WarehouseTaskStatus::Cancelled->value)->exists()) {
            return;
        }

        $prepAt = self::prepDueAt($b);
        $prep = null;
        foreach ([[WarehouseTaskType::Prep, WarehouseTaskStatus::New, $prepAt], [WarehouseTaskType::Return, WarehouseTaskStatus::Awaiting, self::returnDueAt($b)]] as [$type, $status, $due]) {
            $task = WarehouseTask::create(['booking_id' => $b->id, 'type' => $type, 'status' => $status, 'due_at' => $due ?? now()]);
            $task->update(['number' => 'T-'.$task->id]);
            $prep ??= $task;
            foreach ($items as $i) {
                $task->items()->create(['item_type' => $i['type'], 'item_id' => $i['id'], 'qty' => $i['qty']]);
            }
        }

        if (! $notify) {
            return;
        }

        // N-17 (in-app) to every warehouse user: date, time and count only (BR-004)
        $warehouse = User::query()->where('role', Role::WH->value)->where('is_active', true)->get();
        Notices::send($warehouse, 'N-17', [
            'التاريخ' => $prepAt ? AmmanTime::date($prepAt) : '—',
            'الوقت' => $prepAt ? AmmanTime::time($prepAt->format('H:i')) : '—',
            'العدد' => count($items),
        ], WarehouseTasks::url($prep));   // WH-02 (US-056)
    }

    /* ---------- stock (A-51) ---------- */

    /**
     * Ready products leave stock at confirmation (BR-066, A-51) for an event and for a sale. The take is one conditional
     * update (quantity ≥ the qty), so two sales at the same moment cannot take stock below zero (review change US-047): a
     * shortage refuses with E-109. A sale also fixes each line's cost at the average cost of that moment (BR-161), and a
     * made-to-order line of a sale starts as «مطلوب».
     */
    private static function takeReadyProducts(Booking $b, Collection $lines, ?User $actor): void
    {
        foreach ($lines as $line) {
            if (($line->line_type instanceof LineType ? $line->line_type : LineType::tryFrom((string) $line->line_type)) !== LineType::Product || ! $line->ref_id) {
                continue;
            }
            $product = Product::query()->lockForUpdate()->find($line->ref_id);
            if (! $product) {
                continue;
            }
            // the cost of this moment, kept on the line for the booking's profit (BR-084, BR-161)
            $line->forceFill(['cost_fils' => (int) $product->avg_cost_fils * (int) $line->qty])->saveQuietly();
            self::startMadeToOrder($line, $product);
            if ($product->kind !== ProductKind::Ready) {
                continue;
            }

            $qty = (int) $line->qty;
            $from = (int) $product->quantity;
            $taken = Product::query()->whereKey($product->id)->where('quantity', '>=', $qty)
                ->update(['quantity' => DB::raw('quantity - '.$qty)]);
            if ($taken === 0) {
                throw new Refusal(['E-109', ['المنتج' => $product->name, 'المتوفر' => $from]]);
            }

            $to = $from - $qty;
            $product->forceFill(['quantity' => $to])->saveQuietly();
            $product->recordMovement(-$qty, InventoryMovement::SALE, $actor?->id, $b->number);
            // a sale writes «حركة مخزون» (review change US-047); an event keeps its «تعديل كمية» line (US-036b)
            Audit::log($b->type === BookingType::Sale ? 'stock_movement' : 'adjust_qty', $product, [Audit::row('الكمية', (string) $from, (string) $to), Audit::row('الحجز', null, $b->number)]);

        }
    }

    /** A made-to-order line starts as «مطلوب», on the confirmation or when it is added later (US-087). */
    public static function startMadeToOrder(BookingItem $line, ?Product $product = null): void
    {
        $product ??= Product::withTrashed()->find($line->ref_id);
        if ($product?->kind === ProductKind::MadeToOrder && ! $line->product_status) {
            $line->forceFill(['product_status' => ProductStatus::Ordered->value])->save();
        }
    }

    /* ---------- payables (BR-127) ---------- */

    /** The lines that have no payable yet: on the confirmation, and for an item added later (US-087). @return array<int, list<int>> supplier id => the ids of its lines, for N-10 */
    public static function supplierPayables(Booking $b, Collection $lines): array
    {
        $bySupplier = [];
        $due = ($b->type === BookingType::Rental ? $b->delivery_at : null) ?? $b->event_date ?? now();
        foreach ($lines as $line) {
            $type = $line->line_type instanceof LineType ? $line->line_type : LineType::tryFrom((string) $line->line_type);
            if ($type !== LineType::ExternalItem || ! $line->supplier_id) {
                continue;
            }
            $bySupplier[(int) $line->supplier_id][] = (int) $line->id;
            if ($line->payable_id || (int) $line->cost_fils <= 0) {
                continue;
            }
            $payable = Payable::create([
                'type' => PayableType::ExternalStock,
                'booking_id' => $b->id,
                'supplier_id' => $line->supplier_id,
                'description' => $line->name_snapshot.' × '.$line->qty,
                'amount_fils' => (int) $line->cost_fils * max(1, (int) $line->qty),   // the cost is of one piece (prototype makePayables)
                'paid_fils' => 0,
                'due_date' => CarbonImmutable::parse($due)->toDateString(),
                'status' => PayableStatus::Due,
            ]);
            BookingItem::query()->whereKey($line->id)->update(['payable_id' => $payable->id]);
        }

        return $bySupplier;
    }

    /**
     * US-034-d (BR-083, BR-091): a payable for each «مدفوع خارجي» that has none yet, due on the event day (the day the
     * prototype uses). The reference is the item's name, with the payee when there is one. The payment keeps the payable's id.
     */
    public static function externalPayables(Booking $b): void
    {
        $due = ($b->type === BookingType::Rental ? $b->delivery_at : null) ?? $b->event_date ?? now();
        foreach ($b->externalPayments()->whereNull('payable_id')->get() as $p) {
            $payable = Payable::create([
                'type' => PayableType::ExternalPayment,
                'booking_id' => $b->id,
                'description' => $p->payee ? $p->name.' — '.$p->payee : $p->name,
                'amount_fils' => (int) $p->amount_fils,
                'paid_fils' => 0,
                'due_date' => CarbonImmutable::parse($due)->toDateString(),
                'status' => PayableStatus::Due,
            ]);
            $p->update(['payable_id' => $payable->id]);
        }
    }

    /* ---------- commission (BR-150) ---------- */

    /** Event bookings created by a staff member (EM), at the SET-07 rate in force on the confirmation day. */
    private static function commission(Booking $b, CarbonImmutable $now): void
    {
        $creator = $b->creator;
        if ($b->type !== BookingType::Event || ! $creator || $creator->role !== Role::EM || $b->commissions()->exists()) {
            return;
        }
        $rate = (int) (Settings::valueAt('commission_rate', $now) ?? 0);
        $base = (int) $b->final_price_fils;

        Commission::create([
            'user_id' => $creator->id,
            'month' => Commissions::openMonth((int) $creator->id),   // a paid statement does not change (A-90)
            'kind' => CommissionKind::Commission,
            'booking_id' => $b->id,
            'source_date' => $now->toDateString(),
            'base_fils' => $base,
            'rate' => $rate,
            'amount_fils' => intdiv($base * $rate + 5000, 10000),   // rounded to the nearest fils
        ]);
    }

    /* ---------- messages ---------- */

    /** N-01 to the customer; with no number it is logged «لم تُرسل — لا يوجد رقم» (A-86). No customer: nothing. */
    private static function sendCustomer(Booking $b): void
    {
        $c = $b->customer;
        if (! $c) {
            return;
        }
        $start = $b->starts_at ?? $b->delivery_at;
        app(Messenger::class)->toRecipient('customer', $c->id, $c->whatsapp ?: $c->phone, 'N-01', [
            'اسم_العميل' => $c->name,
            'رقم_الحجز' => $b->number,
            'نوع_المناسبة' => $b->eventType?->name ?? $b->type->label(),
            'التاريخ' => $b->event_date ? AmmanTime::date($b->event_date) : ($start ? AmmanTime::date($start) : ''),
            'الوقت' => $start ? AmmanTime::time($start->format('H:i')) : '',
            'المكان' => (string) $b->venue,
            'المدفوع' => Money::number((int) $b->paid_fils),
            'المتبقي' => Money::number(BookingBalance::remaining($b)),
            'واتساب_الفرع' => Phone::format($b->branch?->whatsapp ?: $b->branch?->phone),
        ], $b->id);
    }

    /** N-10 to each supplier of the external stock, with its items and quantities (BR-127). */
    public static function sendSuppliers(Booking $b, array $bySupplier): void
    {
        $staff = $b->responsible;
        foreach ($bySupplier as $supplierId => $lineIds) {
            $supplier = Supplier::find($supplierId);
            if (! $supplier) {
                continue;
            }
            $lines = BookingItem::query()->whereIn('id', $lineIds)->orderBy('sort_order')->orderBy('id')->get();
            $receive = $lines->pluck('supplier_receive_at')->filter()->min();
            $return = $lines->pluck('supplier_return_at')->filter()->max();
            app(Messenger::class)->toRecipient('supplier', $supplier->id, $supplier->whatsapp ?: $supplier->phone, 'N-10', [
                'اسم_المورد' => $supplier->name,
                'التاريخ' => $b->event_date ? AmmanTime::date($b->event_date) : '',
                'الأصناف_والكميات' => $lines->map(fn ($l) => $l->name_snapshot.' × '.$l->qty)->implode('، '),
                'موعد_الاستلام' => $receive ? AmmanTime::dateTime($receive) : '—',
                'موعد_الإرجاع' => $return ? AmmanTime::dateTime($return) : '—',
                'اسم_الموظفة' => (string) $staff?->name,
                'رقم_الموظفة' => Phone::format($staff?->phone),
            ], $b->id);
        }
    }
}
