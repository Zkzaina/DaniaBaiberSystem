<?php

namespace App\Support\Imports;

use App\Models\Supplier;
use App\Support\Phone;

/** Suppliers (Leen, 30-12-2026), with SUP-02's rules: the name once (E-001, E-014), a phone that may be missing (W-601). */
class SuppliersImport extends ImportKind
{
    public function label(): string
    {
        return 'الموردون';
    }

    public function screen(): string
    {
        return 'SUP-01';
    }

    public function columns(): array
    {
        return ['الاسم', 'ما يورّده', 'رقم الهاتف', 'رقم واتساب', 'ملاحظات'];
    }

    public function help(): array
    {
        return [
            ['الاسم', 'إلزامي؛ الاسم الموجود يُتخطى'],
            ['رقم الهاتف', 'اختياري: 07XXXXXXXX'],
            ['رقم واتساب', 'اختياري؛ إذا تُرك فارغاً يُؤخذ رقم الهاتف'],
        ];
    }

    /** The active suppliers: a disabled one would come back active. */
    public function rows(): iterable
    {
        foreach (Supplier::active()->orderBy('id')->lazy(500) as $s) {
            yield [$s->name, (string) $s->supplies, Phone::format($s->phone), Phone::format($s->whatsapp), (string) $s->notes];
        }
    }

    public function check(array $row, array &$seen): array
    {
        [$name, $supplies, $phone, $whatsapp, $notes] = $row;
        $errors = [
            [0, $this->nameError($name, $seen, fn ($n) => Supplier::nameTaken($n))],
            [1, self::tooLong($supplies, 100)],
            [2, $phone !== '' && ! Phone::parse($phone) ? msg('E-002') : null],
            [3, $whatsapp !== '' && ! Phone::parse($whatsapp) ? msg('E-002') : null],
            [4, self::tooLong($notes, 1000)],
        ];

        return array_values(array_filter($errors, fn ($e) => $e[1] !== null));
    }

    public function commit(array $row): void
    {
        [$name, $supplies, $phone, $whatsapp, $notes] = $row;
        $phone = Phone::parse($phone);

        Supplier::create([
            'name' => $name, 'supplies' => $supplies !== '' ? $supplies : null, 'phone' => $phone,
            'whatsapp' => Phone::parse($whatsapp) ?? $phone, 'notes' => $notes !== '' ? $notes : null, 'is_active' => true,
        ]);
    }
}
