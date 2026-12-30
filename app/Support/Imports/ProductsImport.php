<?php

namespace App\Support\Imports;

use App\Enums\ProductKind;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\StockLocation;
use App\Support\Digits;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * Products (prototype columns), with INV-04's rules: Arabic name (E-001, E-014, 100), kind جاهز or حسب الطلب, location,
 * a price per active branch. A ready product needs its quantity (E-008) and may have an opening cost (E-004), from
 * which the average cost starts (A-71); its quantity is written with an «opening» movement. A made-to-order product
 * keeps quantity 0 and no cost, as INV-04 does.
 */
class ProductsImport extends StockImport
{
    public function label(): string
    {
        return 'المنتجات';
    }

    public function screen(): string
    {
        return 'INV-03';
    }

    public function columns(): array
    {
        return ['الاسم بالعربية', 'الاسم بالإنجليزية', 'النوع', 'الموقع', 'الكمية', 'التكلفة الافتتاحية', ...$this->priceColumns()];
    }

    public function help(): array
    {
        return [
            ['الاسم بالعربية', 'إلزامي؛ الاسم الموجود في الكتالوج يُتخطى'],
            ['النوع', 'جاهز أو حسب الطلب'],
            ['الموقع', implode('، ', StockLocation::choices())],
            ['الكمية', 'للمنتج الجاهز: عدد صحيح صفر فأكثر'],
            ['التكلفة الافتتاحية', 'للمنتج الجاهز: مبلغ صفر فأكثر'],
            ['السعر', 'عمود لكل فرع نشط، مبلغ صفر فأكثر'],
        ];
    }

    private static function kind(string $cell): ?ProductKind
    {
        return match ($cell) {
            'جاهز' => ProductKind::Ready,
            'حسب الطلب' => ProductKind::MadeToOrder,
            default => null,
        };
    }

    /** The active products with the quantity they have now; the cost is today's average cost, which an opening cost starts (A-71). */
    public function rows(): iterable
    {
        foreach (Product::query()->where('is_active', true)->with(['prices', 'location'])->orderBy('id')->lazy(500) as $p) {
            $ready = $p->kind === ProductKind::Ready;
            yield [
                (string) $p->name, (string) $p->name_en, $ready ? 'جاهز' : 'حسب الطلب', (string) $p->location?->name,
                $ready ? (int) $p->quantity : '', $ready ? Money::forInput((int) $p->avg_cost_fils) : '', ...$this->priceCells($p),
            ];
        }
    }

    public function check(array $row, array &$seen): array
    {
        [$name, $nameEn, $kind, $location, $qty, $cost] = $row;
        $qty = Digits::latin($qty);
        $cost = self::amount($cost);
        $errors = [];

        if ($e = $this->nameError($name, $seen, fn ($n) => Product::nameTaken($n))) {
            $errors[] = [0, $e];
        }
        if (mb_strlen($nameEn) > 100) {
            $errors[] = [1, msg('E-009', ['الحد' => 100])];
        }
        $k = self::kind($kind);
        if (! $k) {
            $errors[] = [2, self::notOneOf($kind, ['جاهز', 'حسب الطلب'])];
        }
        if (! self::locationId($location)) {
            $errors[] = [3, self::notOneOf($location, StockLocation::choices())];
        }
        if ($k === ProductKind::Ready) {
            if (! preg_match('/^\d{1,9}$/', $qty)) {
                $errors[] = [4, msg($qty === '' ? 'E-001' : 'E-008')];
            }
            if ($cost !== '' && (($fils = Money::parse($cost)) === null || $fils < 0)) {
                $errors[] = [5, msg('E-004')];
            }
        }

        return [...$errors, ...$this->checkPrices($row, 6)];
    }

    public function commit(array $row): void
    {
        [$name, $nameEn, $kind, $location, $qty, $cost] = $row;
        $qty = Digits::latin($qty);
        $cost = self::amount($cost);
        $ready = self::kind($kind) === ProductKind::Ready;
        $opening = $ready && $cost !== '' ? (int) Money::parse($cost) : null;
        $quantity = $ready ? (int) $qty : 0;

        DB::transaction(function () use ($row, $name, $nameEn, $kind, $location, $ready, $opening, $quantity) {
            $product = Product::create([
                'name' => $name,
                'name_en' => $nameEn !== '' ? $nameEn : null,
                'kind' => self::kind($kind),
                'location_id' => self::locationId($location),
                'quantity' => $quantity,
                'opening_cost_fils' => $opening,
                'avg_cost_fils' => $opening ?? 0,   // A-71
                'is_active' => true,
            ]);
            if ($ready) {
                $product->recordMovement($quantity, InventoryMovement::OPENING, $this->user?->id);
            }
            $product->savePrices($this->prices($row, 6));
        });
    }
}
