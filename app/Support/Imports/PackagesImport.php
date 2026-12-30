<?php

namespace App\Support\Imports;

use App\Models\Package;
use Illuminate\Support\Facades\DB;

/**
 * Packages (Leen, 30-12-2026), with CAT-06's rules: the Arabic name once (E-001, E-014), a price per active branch, and
 * a content of catalogue names «الاسم × الكمية» (E-654 empty, E-655 the same item twice). Off the website.
 */
class PackagesImport extends StockImport
{
    public function label(): string
    {
        return 'الباقات';
    }

    public function screen(): string
    {
        return 'CAT-05';
    }

    public function columns(): array
    {
        return ['الاسم بالعربية', 'الاسم بالإنجليزية', ...$this->priceColumns(), 'المحتوى', 'ملاحظة تُنسخ للحجز', 'الوصف بالعربية', 'الوصف بالإنجليزية'];
    }

    public function help(): array
    {
        return [
            ['الاسم بالعربية', 'إلزامي؛ الاسم الموجود يُتخطى'],
            ['السعر', 'عمود لكل فرع نشط، مبلغ صفر فأكثر'],
            ['المحتوى', 'بأسماء الكتالوج: «الاسم × الكمية» مفصولة بـ ؛'],
        ];
    }

    /** The active packages; a content disabled since is left out, as a booking does (W-651). */
    public function rows(): iterable
    {
        foreach (Package::query()->where('is_active', true)->with(['prices', 'items'])->orderBy('id')->lazy(500) as $p) {
            $content = array_filter(Package::resolve($p->itemList()), fn ($r) => $r[3]?->is_active && ! $r[3]->trashed());
            yield [
                $p->name, (string) $p->name_en, ...$this->priceCells($p),
                implode('؛ ', array_map(fn ($r) => $r[3]->name.' × '.$r[2], $content)),
                (string) $p->booking_note, (string) $p->description_ar, (string) $p->description_en,
            ];
        }
    }

    public function check(array $row, array &$seen): array
    {
        $at = 2 + count($this->branches());
        $errors = [
            [0, $this->nameError($row[0], $seen, fn ($n) => Package::nameTaken($n))],
            [1, self::tooLong($row[1], 100)],
            ...$this->checkPrices($row, 2),
            ...array_map(fn ($m) => [$at, $m], self::contentErrors($row[$at])),
            [$at + 1, self::tooLong($row[$at + 1], 500)],
            [$at + 2, self::tooLong($row[$at + 2], 1000)],
            [$at + 3, self::tooLong($row[$at + 3], 1000)],
        ];

        return array_values(array_filter($errors, fn ($e) => $e[1] !== null));
    }

    /** @return list<string> */
    private static function contentErrors(string $cell): array
    {
        $lines = self::lines($cell);
        if ($lines === []) {
            return [msg('E-654')];
        }
        $errors = [];
        $held = [];
        foreach ($lines as [$name, $qty]) {
            $found = self::find($name);
            $key = $found ? $found[0]->value.':'.$found[1]->id : null;
            $error = match (true) {
                ! $found => msg('IMP-NOCAT', ['الاسم' => $name]),
                $qty < 1 => msg('E-008'),
                in_array($key, $held, true) => msg('E-655'),
                default => null,
            };
            $held[] = $key;
            if ($error) {
                $errors[] = $error;
            }
        }

        return $errors;
    }

    public function commit(array $row): void
    {
        $at = 2 + count($this->branches());

        DB::transaction(function () use ($row, $at) {
            $p = Package::create([
                'name' => $row[0], 'name_en' => self::orNull($row[1]), 'booking_note' => self::orNull($row[$at + 1]),
                'description_ar' => self::orNull($row[$at + 2]), 'description_en' => self::orNull($row[$at + 3]), 'is_active' => true,
            ]);
            $p->saveItems(array_map(function ($line) {
                [$type, $item] = self::find($line[0]);

                return [$type->value, $item->id, $line[1]];
            }, self::lines($row[$at])));
            $p->savePrices($this->prices($row, 2));
        });
    }
}
