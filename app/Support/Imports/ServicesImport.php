<?php

namespace App\Support\Imports;

use App\Models\Service;
use Illuminate\Support\Facades\DB;

/**
 * Services (Leen, 30-12-2026), with CAT-02's rules: the Arabic name once (E-001, E-014) and a price per active branch.
 * They come off the website: the switch needs a photo (E-506).
 */
class ServicesImport extends StockImport
{
    public function label(): string
    {
        return 'الخدمات';
    }

    public function screen(): string
    {
        return 'CAT-01';
    }

    public function columns(): array
    {
        return ['الاسم بالعربية', 'الاسم بالإنجليزية', ...$this->priceColumns(), 'الوصف بالعربية', 'الوصف بالإنجليزية'];
    }

    public function help(): array
    {
        return [
            ['الاسم بالعربية', 'إلزامي؛ الاسم الموجود يُتخطى'],
            ['السعر', 'عمود لكل فرع نشط، مبلغ صفر فأكثر'],
        ];
    }

    public function rows(): iterable
    {
        foreach (Service::query()->where('is_active', true)->with('prices')->orderBy('id')->lazy(500) as $s) {
            yield [$s->name, (string) $s->name_en, ...$this->priceCells($s), (string) $s->description_ar, (string) $s->description_en];
        }
    }

    public function check(array $row, array &$seen): array
    {
        $last = 2 + count($this->branches());
        $errors = [
            [0, $this->nameError($row[0], $seen, fn ($n) => Service::nameTaken($n))],
            [1, self::tooLong($row[1], 100)],
            ...$this->checkPrices($row, 2),
            [$last, self::tooLong($row[$last], 1000)],
            [$last + 1, self::tooLong($row[$last + 1], 1000)],
        ];

        return array_values(array_filter($errors, fn ($e) => $e[1] !== null));
    }

    public function commit(array $row): void
    {
        $last = 2 + count($this->branches());

        DB::transaction(function () use ($row, $last) {
            Service::create([
                'name' => $row[0], 'name_en' => self::orNull($row[1]),
                'description_ar' => self::orNull($row[$last]), 'description_en' => self::orNull($row[$last + 1]), 'is_active' => true,
            ])->savePrices($this->prices($row, 2));
        });
    }
}
