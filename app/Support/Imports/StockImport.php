<?php

namespace App\Support\Imports;

use App\Models\Branch;
use App\Models\StockLocation;
use App\Support\ArabicText;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;

/**
 * What items and products share (US-015-a part 3, prototype SET-08): «الموقع» is a stock location name (each active
 * branch or «المستودع», A-70) and there is one price column «السعر — {الفرع}» per active branch, in SET-03 order, as
 * the INV-02 and INV-04 forms have one price field per active branch (E-001 empty, E-004 wrong).
 */
abstract class StockImport extends ImportKind
{
    /** @var array<int, string>|null active branch id => name */
    private ?array $branches = null;

    /** @return array<int, string> active branch id => name, in «الترتيب» order */
    protected function branches(): array
    {
        return $this->branches ??= Branch::choices()->pluck('name', 'id')->all();
    }

    /** @return list<string> */
    protected function priceColumns(): array
    {
        return array_map(fn ($name) => 'السعر — '.$name, array_values($this->branches()));
    }

    /** The active stock location with this name, or null. */
    protected static function locationId(string $name): ?int
    {
        if ($name === '') {
            return null;
        }
        $id = array_search(ArabicText::normalize($name), array_map(fn ($n) => ArabicText::normalize($n), StockLocation::choices()), true);

        return $id === false ? null : (int) $id;
    }

    /**
     * The errors of the price cells starting at column $from.
     *
     * @return list<array{0: int, 1: string}>
     */
    protected function checkPrices(array $row, int $from): array
    {
        $errors = [];
        foreach (array_values($this->branches()) as $i => $name) {
            $cell = $row[$from + $i] ?? '';
            if ($cell === '') {
                $errors[] = [$from + $i, msg('E-001')];
            } elseif (($fils = Money::parse($cell)) === null || $fils < 0) {
                $errors[] = [$from + $i, msg('E-004')];
            }
        }

        return $errors;
    }

    /** @return list<string> the price of each active branch as text, empty when it has none */
    protected function priceCells(Model $record): array
    {
        $prices = $record->priceMap();

        return array_map(fn (int $id) => Money::forInput($prices[$id] ?? null), array_keys($this->branches()));
    }

    /** @return array<int, int> branch id => fils, for HasBranchPrices::savePrices() */
    protected function prices(array $row, int $from): array
    {
        $out = [];
        foreach (array_keys($this->branches()) as $i => $branchId) {
            $out[$branchId] = (int) Money::parse($row[$from + $i]);
        }

        return $out;
    }

    /** A name already in the catalogue, or repeated from an earlier row of the file, is E-014. */
    protected function nameError(string $name, array &$seen, callable $taken): ?string
    {
        if ($name === '') {
            return msg('E-001');
        }
        if (mb_strlen($name) > 100) {
            return msg('E-009', ['الحد' => 100]);
        }
        $key = 'name:'.ArabicText::normalize($name);
        $error = isset($seen[$key]) || $taken($name) ? msg('E-014') : null;
        $seen[$key] = true;

        return $error;
    }
}
