<?php

namespace App\Support\Imports;

use App\Enums\PurchaseStatus;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Support\AmmanTime;
use App\Support\ArabicText;
use App\Support\Digits;
use App\Support\Money;
use App\Support\PurchaseNumbers;
use App\Support\PurchaseOrders;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Purchase orders (Leen, 30-12-2026), with SUP-05's rules. Each row is one order «منتظر الاستلام» with its payable (A-78);
 * the stock changes only when the warehouse receives it (WH-05). The keeper gets no N-25 for them, as an imported booking
 * sends no N-17 (team decision 16): he sees them in WH-04. The same order of the same supplier again is «مكرر».
 */
class PurchasesImport extends ImportKind
{
    public function label(): string
    {
        return 'المشتريات';
    }

    public function screen(): string
    {
        return 'SUP-04';
    }

    public function columns(): array
    {
        return ['المورد', 'تاريخ الأمر', 'التاريخ المتوقع', 'الأصناف', 'ملاحظات'];
    }

    public function help(): array
    {
        return [
            ['المورد', 'اسمه كما في «الموردون»'],
            ['تاريخ الأمر', 'dd/mm/yyyy؛ إذا تُرك فارغاً فهو اليوم'],
            ['التاريخ المتوقع', 'dd/mm/yyyy، في تاريخ الأمر أو بعده'],
            ['الأصناف', '«المنتج × الكمية × سعر الحبة» مفصولة بـ ؛ والمنتج باسمه كما في «المنتجات»'],
        ];
    }

    /** The orders still awaited: a received one would come back and be received twice. */
    public function rows(): iterable
    {
        foreach (Purchase::query()->where('status', PurchaseStatus::Awaiting)->with(['supplier', 'lines.product'])->orderBy('id')->lazy(500) as $p) {
            yield [
                (string) $p->supplier?->name, AmmanTime::date($p->order_date), AmmanTime::date($p->expected_date),
                $p->lines->map(fn ($l) => $l->product?->name.' × '.$l->qty.' × '.Money::forInput((int) $l->unit_cost_fils))->implode('؛ '),
                (string) $p->notes,
            ];
        }
    }

    public function check(array $row, array &$seen): array
    {
        [$supplier, $from, $to, $lines, $notes] = $row;
        $errors = [];

        $supplierId = self::supplierId($supplier);
        if (! $supplierId) {
            $errors[] = [0, $supplier === '' ? msg('E-001') : msg('E-904')];
        }
        $start = self::orderDate($from);
        if (! $start) {
            $errors[] = [1, msg('E-005')];
        }
        $end = AmmanTime::parseDate($to);
        if (! $end) {
            $errors[] = [2, msg($to === '' ? 'E-001' : 'E-005')];
        } elseif ($start && $end->lt($start)) {
            $errors[] = [2, msg('E-016')];
        }

        $items = self::items($lines);
        if ($items === []) {
            $errors[] = [3, msg('E-604')];
        }
        foreach ($items as $l) {
            if ($error = $l['error']) {
                $errors[] = [3, $error];
            }
        }
        if ($error = self::tooLong($notes, 500)) {
            $errors[] = [4, $error];
        }
        if ($errors) {
            return $errors;
        }

        $key = implode('|', [$supplierId, $start->toDateString(), $end->toDateString(), self::signature($items)]);
        $same = isset($seen[$key]) || Purchase::query()->where('supplier_id', $supplierId)->where('status', '!=', PurchaseStatus::Cancelled)
            ->whereDate('order_date', $start->toDateString())->whereDate('expected_date', $end->toDateString())->with('lines')->get()
            ->contains(fn (Purchase $p) => self::signature($p->lines->toArray()) === self::signature($items));
        $seen[$key] = true;

        return $same ? [[3, msg('IMP-DUP')]] : [];
    }

    public function commit(array $row): void
    {
        [$supplier, $from, $to, $lines, $notes] = $row;
        $items = self::items($lines);

        DB::transaction(function () use ($supplier, $from, $to, $items, $notes) {
            $p = Purchase::create([
                'number' => PurchaseNumbers::next(), 'supplier_id' => self::supplierId($supplier),
                'order_date' => self::orderDate($from), 'expected_date' => AmmanTime::parseDate($to), 'notes' => self::orNull($notes),
                'status' => PurchaseStatus::Awaiting, 'total_fils' => array_sum(array_map(fn ($l) => $l['qty'] * $l['unit_cost_fils'], $items)),
                'created_by' => $this->user?->id,
            ]);
            foreach ($items as $i => $l) {
                $p->lines()->create([
                    'product_id' => $l['product_id'], 'qty' => $l['qty'], 'unit_cost_fils' => $l['unit_cost_fils'],
                    'total_fils' => $l['qty'] * $l['unit_cost_fils'], 'sort' => $i + 1,
                ]);
            }
            PurchaseOrders::createPayable($p);
        });
    }

    private static function orderDate(string $cell): ?CarbonImmutable
    {
        return $cell === '' ? CarbonImmutable::today(AmmanTime::ZONE) : AmmanTime::parseDate($cell);
    }

    private static function supplierId(string $name): ?int
    {
        return $name === '' ? null : Supplier::active()->where('name_search', ArabicText::normalize($name))->value('id');
    }

    /** What makes two orders the same: their products, quantities and prices, in any order. */
    private static function signature(array $lines): string
    {
        $parts = array_map(fn ($l) => $l['product_id'].'*'.$l['qty'].'*'.(int) $l['unit_cost_fils'], $lines);
        sort($parts);

        return implode(',', $parts);
    }

    /** @return list<array{product_id: ?int, qty: int, unit_cost_fils: int, error: ?string}> */
    private static function items(string $cell): array
    {
        return array_map(function (string $part) {
            $bits = array_map('trim', explode('×', $part));
            if (count($bits) !== 3) {
                return ['product_id' => null, 'qty' => 0, 'unit_cost_fils' => 0, 'error' => msg('IMP-POLINE', ['الاسم' => mb_substr($part, 0, 60)])];
            }
            $id = Product::query()->where('is_active', true)->where('name_search', ArabicText::normalize($bits[0]))->value('id');
            $qty = Digits::quantity($bits[1]);
            $unit = Money::parse(self::amount($bits[2]));

            return ['product_id' => $id, 'qty' => $qty ?? 0, 'unit_cost_fils' => $unit ?? 0, 'error' => match (true) {
                ! $id => msg('IMP-NOCAT', ['الاسم' => $bits[0]]),
                $qty === null => msg('E-008'),
                $unit === null || $unit < 0 => msg('E-004'),
                default => null,
            }];
        }, self::parts($cell));
    }
}
