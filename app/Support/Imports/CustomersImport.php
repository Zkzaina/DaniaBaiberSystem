<?php

namespace App\Support\Imports;

use App\Enums\CustomerSource;
use App\Models\Customer;
use App\Support\Phone;

/**
 * Customers (prototype columns). A row needs a name or a phone (E-302); a number already belonging to a customer,
 * or repeated from an earlier row of the file, is «مكرر» after CMP-08 normalising (BR-101); the first one in the
 * file is kept. WhatsApp follows the phone when empty (BR-100). Imported customers start with no points or credit
 * (A-108): nothing is written to those ledgers.
 */
class CustomersImport extends ImportKind
{
    public function label(): string
    {
        return 'العملاء';
    }

    public function screen(): string
    {
        return 'CUS-01';
    }

    public function columns(): array
    {
        return ['الاسم', 'رقم الهاتف', 'رقم واتساب', 'المنطقة', 'مصدر العميل', 'ملاحظات'];
    }

    public function help(): array
    {
        return [
            ['الاسم', 'اختياري إذا وُجد رقم الهاتف'],
            ['رقم الهاتف', '07XXXXXXXX؛ الرقم الموجود يُتخطى كمكرر'],
            ['رقم واتساب', 'اختياري؛ إذا كان فارغاً يُستخدم رقم الهاتف'],
            ['مصدر العميل', implode('، ', CustomerSource::options())],
        ];
    }

    public function rows(): iterable
    {
        foreach (Customer::query()->orderBy('id')->lazy(500) as $c) {
            yield [
                (string) $c->name, Phone::format($c->phone), Phone::format($c->whatsapp), (string) $c->area,
                (string) $c->source?->label(), (string) $c->notes,
            ];
        }
    }

    public function check(array $row, array &$seen): array
    {
        [$name, $phone, $whatsapp, $area, , $notes] = $row;
        $errors = [];
        $parsed = $phone !== '' ? Phone::parse($phone) : null;

        if ($name === '' && $phone === '') {
            $errors[] = [0, msg('E-302')];
        }
        if (mb_strlen($name) > 100) {
            $errors[] = [0, msg('E-009', ['الحد' => 100])];
        }
        if ($phone !== '' && ! $parsed) {
            $errors[] = [1, msg('E-002')];
        }
        if ($parsed && (isset($seen[$parsed]) || Customer::query()->where('phone', $parsed)->exists())) {
            $errors[] = [1, msg('IMP-DUP')];
        }
        if ($parsed) {
            $seen[$parsed] = true;
        }
        if ($whatsapp !== '' && ! Phone::parse($whatsapp)) {
            $errors[] = [2, msg('E-002')];
        }
        if (mb_strlen($area) > 100) {
            $errors[] = [3, msg('E-009', ['الحد' => 100])];
        }
        if (mb_strlen($notes) > 1000) {
            $errors[] = [5, msg('E-009', ['الحد' => 1000])];
        }

        return $errors;
    }

    public function commit(array $row): void
    {
        [$name, $phone, $whatsapp, $area, $source, $notes] = $row;
        $phone = Phone::parse($phone);

        Customer::query()->create([
            'name' => $name !== '' ? $name : null,
            'phone' => $phone,
            'whatsapp' => Phone::parse($whatsapp) ?? $phone,
            'area' => $area !== '' ? $area : null,
            'source' => self::source($source),
            'notes' => $notes !== '' ? $notes : null,
        ]);
    }

    /** «مصدر العميل» by its Arabic name or its code; anything else is left empty. */
    public static function source(string $text): ?string
    {
        foreach (CustomerSource::options() as $value => $label) {
            if ($text === $label || mb_strtolower($text) === $value) {
                return $value;
            }
        }

        return null;
    }
}
