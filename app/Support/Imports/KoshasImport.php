<?php

namespace App\Support\Imports;

use App\Models\Kosha;
use App\Models\StockLocation;
use Illuminate\Support\Facades\DB;

/**
 * Koshas (Leen, 30-12-2026), with CAT-04's rules: the Arabic name once (E-001, E-014), the location, a price per active
 * branch, and the option groups written «الثيمة: زفاف، كلاسيك؛ الورد: أحمر» (E-009, E-652, E-653). Off the website.
 */
class KoshasImport extends StockImport
{
    public function label(): string
    {
        return 'الكوشات';
    }

    public function screen(): string
    {
        return 'CAT-03';
    }

    public function columns(): array
    {
        return ['الاسم بالعربية', 'الاسم بالإنجليزية', 'الموقع', ...$this->priceColumns(), 'الخيارات', 'الوصف بالعربية', 'الوصف بالإنجليزية'];
    }

    public function help(): array
    {
        return [
            ['الاسم بالعربية', 'إلزامي؛ الاسم الموجود يُتخطى'],
            ['الموقع', implode('، ', StockLocation::choices())],
            ['السعر', 'عمود لكل فرع نشط، مبلغ صفر فأكثر'],
            ['الخيارات', 'اختياري، مثل: الثيمة: زفاف، كلاسيك؛ الورد: أحمر، أبيض'],
        ];
    }

    public function rows(): iterable
    {
        foreach (Kosha::query()->where('is_active', true)->with(['prices', 'location', 'groups.values'])->orderBy('id')->lazy(500) as $k) {
            yield [
                $k->name, (string) $k->name_en, (string) $k->location?->name, ...$this->priceCells($k),
                $k->groups->map(fn ($g) => $g->name.': '.$g->values->pluck('value')->implode('، '))->implode('؛ '),
                (string) $k->description_ar, (string) $k->description_en,
            ];
        }
    }

    public function check(array $row, array &$seen): array
    {
        $last = 3 + count($this->branches());
        $errors = [
            [0, $this->nameError($row[0], $seen, fn ($n) => Kosha::nameTaken($n))],
            [1, self::tooLong($row[1], 100)],
            [2, self::locationId($row[2]) ? null : self::notOneOf($row[2], StockLocation::choices())],
            ...$this->checkPrices($row, 3),
            [$last, self::groupsError($row[$last])],
            [$last + 1, self::tooLong($row[$last + 1], 1000)],
            [$last + 2, self::tooLong($row[$last + 2], 1000)],
        ];

        return array_values(array_filter($errors, fn ($e) => $e[1] !== null));
    }

    public function commit(array $row): void
    {
        $last = 3 + count($this->branches());

        DB::transaction(function () use ($row, $last) {
            $k = Kosha::create([
                'name' => $row[0], 'name_en' => self::orNull($row[1]), 'location_id' => self::locationId($row[2]),
                'description_ar' => self::orNull($row[$last + 1]), 'description_en' => self::orNull($row[$last + 2]), 'is_active' => true,
            ]);
            $k->saveGroups(self::groups($row[$last]));
            $k->savePrices($this->prices($row, 3));
        });
    }

    /** @return list<array{0: string, 1: list<string>}> [name, options]; a part with no «:» has an empty name */
    private static function groups(string $cell): array
    {
        return array_map(function (string $part) {
            [$name, $values] = str_contains($part, ':') ? explode(':', $part, 2) : ['', $part];

            return [trim($name), array_values(array_filter(array_map('trim', preg_split('/[،,]/u', $values)), fn ($v) => $v !== ''))];
        }, self::parts($cell));
    }

    private static function groupsError(string $cell): ?string
    {
        $names = [];
        foreach (self::groups($cell) as $i => [$name, $values]) {
            $error = match (true) {
                $name === '' => msg('IMP-GROUP', ['الاسم' => mb_substr(self::parts($cell)[$i], 0, 60)]),
                $values === [] => msg('E-653'),
                in_array($name, $names, true) || count(array_unique($values)) !== count($values) => msg('E-652'),
                default => self::tooLong($name, 50) ?? collect($values)->map(fn ($v) => self::tooLong($v, 50))->filter()->first(),
            };
            if ($error) {
                return $error;
            }
            $names[] = $name;
        }

        return null;
    }
}
