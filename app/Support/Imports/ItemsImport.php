<?php

namespace App\Support\Imports;

use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\StockLocation;
use App\Support\Digits;
use Illuminate\Support\Facades\DB;

/**
 * Rental items (prototype columns), with INV-02's rules: Arabic name (E-001, E-014, 100), location (E-001), quantity
 * zero or more (E-008), a price per active branch, «يُؤجَّر» نعم or لا (empty = نعم). The quantity is written with an
 * «opening» movement (A-69), as a new item in INV-02.
 */
class ItemsImport extends StockImport
{
    public function label(): string
    {
        return 'الأغراض';
    }

    public function screen(): string
    {
        return 'INV-01';
    }

    public function columns(): array
    {
        return ['الاسم بالعربية', 'الاسم بالإنجليزية', 'الموقع', 'الكمية', ...$this->priceColumns(), 'يُؤجَّر'];
    }

    public function help(): array
    {
        return [
            ['الاسم بالعربية', 'إلزامي؛ الاسم الموجود في الكتالوج يُتخطى'],
            ['الموقع', implode('، ', StockLocation::choices())],
            ['الكمية', 'عدد صحيح صفر فأكثر'],
            ['السعر', 'عمود لكل فرع نشط، مبلغ صفر فأكثر'],
            ['يُؤجَّر', 'نعم أو لا'],
        ];
    }

    /** The active items with the quantity they have now. */
    public function rows(): iterable
    {
        foreach (InventoryItem::query()->where('is_active', true)->with(['prices', 'location'])->orderBy('id')->lazy(500) as $i) {
            yield [(string) $i->name, (string) $i->name_en, (string) $i->location?->name, (int) $i->quantity, ...$this->priceCells($i), $i->is_rentable ? 'نعم' : 'لا'];
        }
    }

    public function check(array $row, array &$seen): array
    {
        [$name, $nameEn, $location, $qty] = $row;
        $qty = Digits::latin($qty);
        $rentCol = 4 + count($this->branches());
        $errors = [];

        if ($e = $this->nameError($name, $seen, fn ($n) => InventoryItem::nameTaken($n))) {
            $errors[] = [0, $e];
        }
        if (mb_strlen($nameEn) > 100) {
            $errors[] = [1, msg('E-009', ['الحد' => 100])];
        }
        if (! self::locationId($location)) {
            $errors[] = [2, self::notOneOf($location, StockLocation::choices())];
        }
        if (! preg_match('/^\d{1,9}$/', $qty)) {
            $errors[] = [3, msg($qty === '' ? 'E-001' : 'E-008')];
        }
        $errors = [...$errors, ...$this->checkPrices($row, 4)];
        if (! in_array($row[$rentCol] ?? '', ['', 'نعم', 'لا'], true)) {
            $errors[] = [$rentCol, self::notOneOf($row[$rentCol], ['نعم', 'لا'])];
        }

        return $errors;
    }

    public function commit(array $row): void
    {
        [$name, $nameEn, $location, $qty] = $row;
        $qty = Digits::latin($qty);

        DB::transaction(function () use ($row, $name, $nameEn, $location, $qty) {
            $item = InventoryItem::create([
                'name' => $name,
                'name_en' => $nameEn !== '' ? $nameEn : null,
                'location_id' => self::locationId($location),
                'quantity' => (int) $qty,
                'is_rentable' => ($row[4 + count($this->branches())] ?? '') !== 'لا',
                'is_active' => true,
            ]);
            $item->recordMovement((int) $qty, InventoryMovement::OPENING, $this->user?->id);
            $item->savePrices($this->prices($row, 4));
        });
    }
}
