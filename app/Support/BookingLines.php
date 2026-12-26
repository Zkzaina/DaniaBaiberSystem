<?php

namespace App\Support;

use App\Enums\LineType;
use App\Models\Booking;
use App\Models\BookingExternalPayment;
use App\Models\BookingItem;
use App\Models\Package;
use App\Models\Product;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The catalogue lines of a booking on BKG-03 step 2 (US-034-a). A line is a row of the form:
 *   uid     the form's key: a saved line is 'b{booking_items.id}', a new one 'n…'
 *   id      booking_items.id, or null for a new line
 *   type    LineType value (service, kosha, or the type of a package's content)
 *   ref_id  the catalogue row
 *   name    the name at the time of the booking (a snapshot)
 *   qty     quantity (a kosha is always 1)
 *   unit    unit price in fils (a snapshot: a later catalogue change never changes a saved line)
 *   edited  the price differs from the branch price («سعر معدّل»)
 *   options kosha choices as text: «الثيمة: زفاف، الألوان: عنابي» (the group name first)
 *   note    the line note
 *   due     the delivery date of a made-to-order product (Y-m-d), or null (US-034-b)
 *   parent  the uid of the package line this row belongs to, or null
 *   supplier, supplier_name, cost, pickup, back, ext_status  a supplier item only (US-034-c): the supplier id and name,
 *           the cost to the supplier in fils, the pickup and return times (Y-m-d H:i), and the supplier return status
 *           («مطلوب» for a new line). ref_id is null for a supplier item: it has no catalogue row.
 *
 * A package line is one line at its branch price; its contents sit under it at price 0 («ضمن الباقة»). The suggested
 * price is the sum of every line (A-36): team amounts and external payments are costs and never part of it.
 */
final class BookingLines
{
    /** The labels of the line types in the audit and the warnings. */
    public const TYPE_LABELS = [
        'package' => 'باقة', 'service' => 'خدمة', 'kosha' => 'كوشة', 'inventory_item' => 'غرض تأجير',
        'product' => 'منتج', 'external_item' => 'مخزون خارجي', 'other_request' => 'طلب آخر',
        self::EXTERNAL_PAYMENT => 'مدفوع خارجي',
    ];

    /** The supplier return status of a new supplier item («مطلوب»; BookingPage::EXTERNAL_STATUS). */
    public const ORDERED = 'ordered';

    /** The form's kind for «مدفوع خارجي» (BR-083): a row of booking_external_payments, never of booking_items. */
    public const EXTERNAL_PAYMENT = 'external_payment';

    public static function uid(): string
    {
        return 'n'.Str::lower(Str::random(8));
    }

    public static function total(array $row): int
    {
        return (int) $row['qty'] * (int) $row['unit'];
    }

    public static function suggested(array $rows): int
    {
        $customer = array_filter($rows, fn (array $r) => $r['type'] !== self::EXTERNAL_PAYMENT);

        return array_sum(array_map(fn (array $r) => self::total($r), $customer));
    }

    /** The rows of a saved booking, in their order. */
    public static function rowsOf(Booking $b): array
    {
        $lines = $b->items()->with('supplier:id,name')->orderBy('sort_order')->orderBy('id')->get()->map(fn (BookingItem $i) => [
            'uid' => 'b'.$i->id,
            'id' => $i->id,
            'type' => $i->line_type->value,
            'ref_id' => $i->ref_id,
            'name' => $i->name_snapshot,
            'qty' => (int) $i->qty,
            'unit' => (int) $i->unit_price_fils,
            'edited' => (bool) $i->price_edited,
            'options' => $i->kosha_options,
            'note' => $i->notes,
            'due' => $i->delivery_due_at?->toDateString(),
            'parent' => $i->parent_line_id ? 'b'.$i->parent_line_id : null,
            'supplier' => $i->supplier_id,
            'supplier_name' => $i->supplier?->name,
            'cost' => $i->cost_fils !== null ? (int) $i->cost_fils : null,
            'pickup' => $i->supplier_receive_at?->format('Y-m-d H:i'),
            'back' => $i->supplier_return_at?->format('Y-m-d H:i'),
            'ext_status' => $i->supplier_return_status,
        ])->values()->all();

        $payments = $b->externalPayments->map(fn (BookingExternalPayment $p) => [
            'uid' => 'p'.$p->id,
            'id' => $p->id,
            'type' => self::EXTERNAL_PAYMENT,
            'ref_id' => null,
            'name' => $p->name,
            'qty' => 1,
            'unit' => (int) $p->amount_fils,
            'edited' => false,
            'options' => null,
            'note' => null,
            'due' => null,
            'parent' => null,
            'payee' => $p->payee,
        ])->values()->all();

        return [...$lines, ...$payments];
    }

    /** «الثيمة: زفاف، الألوان: عنابي»: the chosen options only, in the group order (the group name is kept with each). */
    public static function optionsText(array $choices): ?string
    {
        $parts = [];
        foreach ($choices as $group => $value) {
            if ($value !== '') {
                $parts[] = $group.': '.$value;
            }
        }

        return $parts ? implode('، ', $parts) : null;
    }

    /** The choices of a kosha line, as group name => option, from its saved text. */
    public static function optionsOf(?string $text): array
    {
        $out = [];
        foreach (array_filter(explode('، ', (string) $text)) as $part) {
            [$group, $value] = array_pad(explode(': ', $part, 2), 2, '');
            $out[$group] = $value;
        }

        return $out;
    }

    /** The branch price of a catalogue row (0 when it has none yet: BranchPrices shows the gap). */
    public static function priceAt(string $type, int $refId, int $branchId): int
    {
        $class = Package::ITEM_TYPES[$type][1] ?? null;
        $item = $class ? $class::query()->whereKey($refId)->first() : null;

        return (int) ($item?->priceFor($branchId) ?? 0);
    }

    /** Changing the branch re-prices every catalogue line at its price and drops «سعر معدّل». Package lines keep their price (A-45). */
    public static function reprice(array $rows, int $branchId): array
    {
        return array_map(function (array $r) use ($branchId) {
            if ($r['parent'] === null && in_array($r['type'], [LineType::Service->value, LineType::Kosha->value, LineType::InventoryItem->value, LineType::Product->value], true)) {
                $r['unit'] = self::priceAt($r['type'], (int) $r['ref_id'], $branchId);
                $r['edited'] = false;
            }

            return $r;
        }, $rows);
    }

    /**
     * The quantity of stock items and ready products that the other lines of this form already hold, as «النوع:رقم» =>
     * qty. The row with $exceptUid (the line being edited) is left out.
     *
     * @return array<string, int>
     */
    public static function heldElsewhere(array $rows, ?string $exceptUid = null): array
    {
        $held = [];
        foreach ($rows as $r) {
            if ($r['uid'] === $exceptUid || ! in_array($r['type'], [LineType::InventoryItem->value, LineType::Product->value], true)) {
                continue;
            }
            $key = $r['type'].':'.$r['ref_id'];
            $held[$key] = ($held[$key] ?? 0) + (int) $r['qty'];
        }

        return $held;
    }

    /**
     * The default delivery date of a made-to-order product (A-72): today plus its lead days when set, else the booking's
     * date (Y-m-d); null when neither is known, and then the window asks for it (E-001).
     */
    public static function defaultDue(Product $product, ?string $eventDate): ?string
    {
        if ($product->lead_days !== null) {
            return CarbonImmutable::now(AmmanTime::ZONE)->startOfDay()->addDays((int) $product->lead_days)->toDateString();
        }

        return $eventDate;
    }

    /** «النوع: الاسم × الكمية»، … for the audit of a new booking (BR-034). */
    public static function itemsText(array $rows): string
    {
        return implode('، ', array_map(
            fn (array $r) => (self::TYPE_LABELS[$r['type']] ?? $r['type']).': '.$r['name'].' × '.$r['qty'],
            $rows,
        ));
    }

    /**
     * Saves the rows of BKG-03 step 2 with the booking. A row with an id is that saved line; a row without one is new;
     * saved lines that are not in the rows are soft-deleted (with their contents). Package lines are written first, so
     * their contents get the package's id. Changes to a saved booking are logged (BR-034, BKG-03 audit); the first save
     * of a new booking passes $creating, because «إنشاء» already lists the lines.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    public static function syncDraft(Booking $b, array $rows, User $actor, bool $creating = false): void
    {
        $payments = array_values(array_filter($rows, fn (array $r) => $r['type'] === self::EXTERNAL_PAYMENT));
        $rows = array_values(array_filter($rows, fn (array $r) => $r['type'] !== self::EXTERNAL_PAYMENT));

        /** @var Collection<int, BookingItem> $before */
        $before = $b->items()->get()->keyBy('id');
        $keep = array_values(array_filter(array_column($rows, 'id')));
        $audit = [];

        foreach ($before->except($keep) as $gone) {
            if (! $creating) {
                $audit[] = Audit::row('حذف بند', $gone->name_snapshot.' × '.$gone->qty, Audit::NONE);
            }
            $gone->delete();
        }

        $ids = [];
        foreach ($rows as $i => $r) {
            if ($r['parent'] === null) {
                $ids[$r['uid']] = self::save($b, $r, null, $i + 1, $before, $audit, $creating);
            }
        }
        foreach ($rows as $i => $r) {
            if ($r['parent'] !== null) {
                $ids[$r['uid']] = self::save($b, $r, $ids[$r['parent']] ?? null, $i + 1, $before, $audit, $creating);
            }
        }

        self::syncPayments($b, $payments, $audit, $creating);

        if ($audit !== [] && ! $creating) {
            Audit::log(Audit::UPDATE, $b, $audit, $actor);
        }
    }

    /**
     * US-034-d (BR-083): the «مدفوع خارجي» rows of the form. A saved one keeps its id and is updated; one that is not
     * in the rows is soft-deleted. Nothing writes a payable here: the payable comes on confirmation (US-036, A-25).
     *
     * @param  list<array<string, mixed>>  $payments
     * @param  array<int, mixed>  $audit
     */
    private static function syncPayments(Booking $b, array $payments, array &$audit, bool $creating): void
    {
        $before = $b->externalPayments()->get()->keyBy('id');
        $keep = array_values(array_filter(array_column($payments, 'id')));

        foreach ($before->except($keep) as $gone) {
            if (! $creating) {
                $audit[] = Audit::row('حذف مدفوع خارجي', $gone->name.' ('.Money::number((int) $gone->amount_fils).')', Audit::NONE);
            }
            $gone->delete();
        }

        foreach ($payments as $i => $r) {
            $data = [
                'name' => $r['name'],
                'payee' => ($r['payee'] ?? null) ?: null,
                'amount_fils' => $r['unit'],
                'sort_order' => $i + 1,
            ];

            $old = $r['id'] ? $before->get($r['id']) : null;
            if ($old === null) {
                $b->externalPayments()->create($data);
                if (! $creating) {
                    $audit[] = Audit::row('إضافة مدفوع خارجي', null, $r['name'].' ('.Money::number($r['unit']).')');
                }

                continue;
            }

            if (! $creating) {
                if ($old->name !== $r['name']) {
                    $audit[] = Audit::row('اسم مدفوع خارجي', $old->name, $r['name']);
                }
                if ((int) $old->amount_fils !== $r['unit']) {
                    $audit[] = Audit::row('مبلغ «'.$r['name'].'»', Money::number((int) $old->amount_fils), Money::number($r['unit']));
                }
            }
            $old->update($data);
        }
    }

    /** @param  array<int, mixed>  $audit */
    private static function save(Booking $b, array $r, ?int $parentId, int $sort, Collection $before, array &$audit, bool $creating): int
    {
        $data = [
            'line_type' => $r['type'],
            'ref_id' => $r['ref_id'],
            'name_snapshot' => $r['name'],
            'qty' => $r['qty'],
            'unit_price_fils' => $r['unit'],
            'total_fils' => self::total($r),
            'price_edited' => (bool) $r['edited'],
            'kosha_options' => $r['options'] ?: null,
            'notes' => $r['note'] ?: null,
            'delivery_due_at' => ($r['due'] ?? null) ? $r['due'].' 00:00:00' : null,
            'parent_line_id' => $parentId,
            'sort_order' => $sort,
        ];

        $external = $r['type'] === LineType::ExternalItem->value;
        if ($external) {
            // US-034-c: a supplier item keeps its supplier, its cost and its dates. A new line starts «مطلوب» (ordered) and
            // «غير مؤكد» (no supplier confirmation yet); a saved line keeps its status and confirmation.
            $data += [
                'supplier_id' => $r['supplier'] ?? null,
                'cost_fils' => $r['cost'] ?? null,
                'supplier_receive_at' => $r['pickup'] ?? null,
                'supplier_return_at' => $r['back'] ?? null,
            ];
        }

        $old = $r['id'] ? $before->get($r['id']) : null;
        if ($old === null) {
            if ($external) {
                $data += ['supplier_return_status' => self::ORDERED, 'supplier_confirmed_at' => null];
            }
            $line = $b->items()->create($data);
            if (! $creating) {
                $audit[] = Audit::row('إضافة بند', null, $r['name'].' × '.$r['qty'].' ('.Money::number($r['unit']).')');
            }

            return $line->id;
        }

        if ($external && ! $creating) {
            $oldSupplier = $old->supplier?->name;
            if ((int) $old->supplier_id !== (int) ($r['supplier'] ?? 0)) {
                $audit[] = Audit::row('مورد «'.$r['name'].'»', $oldSupplier, $r['supplier_name'] ?? null);
                $data += ['supplier_confirmed_at' => null, 'supplier_confirmed_by' => null];   // the new supplier has not confirmed (US-028)
            }
            if ((int) $old->cost_fils !== (int) ($r['cost'] ?? 0)) {
                $audit[] = Audit::row('تكلفة «'.$r['name'].'»', Money::number((int) $old->cost_fils), Money::number((int) ($r['cost'] ?? 0)));
            }
            $oldPickup = $old->supplier_receive_at?->format('Y-m-d H:i');
            if ($oldPickup !== ($r['pickup'] ?? null)) {
                $audit[] = Audit::row('استلام «'.$r['name'].'» من المورد', $oldPickup, $r['pickup'] ?? null);
            }
            $oldBack = $old->supplier_return_at?->format('Y-m-d H:i');
            if ($oldBack !== ($r['back'] ?? null)) {
                $audit[] = Audit::row('إرجاع «'.$r['name'].'» للمورد', $oldBack, $r['back'] ?? null);
            }
        }

        if (! $creating && (int) $old->qty !== (int) $r['qty']) {
            $audit[] = Audit::row('كمية «'.$r['name'].'»', (string) $old->qty, (string) $r['qty']);
        }
        $oldDue = $old->delivery_due_at?->toDateString();
        if (! $creating && $oldDue !== ($r['due'] ?? null)) {
            $audit[] = Audit::row(
                'موعد التسليم «'.$r['name'].'»',
                $oldDue ? CarbonImmutable::parse($oldDue)->format('d/m/Y') : null,
                ($r['due'] ?? null) ? CarbonImmutable::parse($r['due'])->format('d/m/Y') : null,
            );
        }
        if (! $creating && (int) $old->unit_price_fils !== (int) $r['unit']) {
            $audit[] = Audit::row('سعر «'.$r['name'].'»', Money::number((int) $old->unit_price_fils), Money::number((int) $r['unit']));
        }
        $old->fill($data)->save();

        return $old->id;
    }
}
