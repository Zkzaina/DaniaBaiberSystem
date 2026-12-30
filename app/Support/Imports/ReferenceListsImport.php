<?php

namespace App\Support\Imports;

use App\Enums\AutoFill;
use App\Livewire\Settings\ReferenceListsPage;
use App\Support\ArabicText;
use App\Support\Money;

/**
 * The six SET-04 lists in one file (Leen, 30-12-2026): the list, the name (E-001, E-014, 60) and the fields that only
 * some lists have. New items go to the end of their list, active.
 */
class ReferenceListsImport extends ImportKind
{
    public function label(): string
    {
        return 'القوائم المرجعية';
    }

    public function screen(): string
    {
        return 'SET-04';
    }

    public function columns(): array
    {
        return ['القائمة', 'الاسم', 'الاسم بالإنجليزية', 'تعبئة تلقائية من', 'رمز اللون', 'المبلغ الافتراضي'];
    }

    public function help(): array
    {
        return [
            ['القائمة', implode('، ', self::names())],
            ['الاسم', 'إلزامي؛ الاسم الموجود في القائمة يُتخطى'],
            ['الاسم بالإنجليزية', 'اختياري، لأنواع المناسبات'],
            ['تعبئة تلقائية من', 'اختياري، لتصنيفات التنظيمات: '.implode('، ', self::fills())],
            ['رمز اللون', 'اختياري، لألوان اللباس، مثل: #771d36'],
            ['المبلغ الافتراضي', 'اختياري، لأنواع المخالفات'],
        ];
    }

    public function rows(): iterable
    {
        foreach (ReferenceListsPage::TABS as [$model, $list]) {
            foreach ($model::choices() as $i) {
                yield [$list, $i->name, (string) $i->name_en, (string) $i->auto_fill?->label(), (string) $i->color, Money::forInput($i->default_amount_fils)];
            }
        }
    }

    public function check(array $row, array &$seen): array
    {
        [$list, $name, $nameEn, $fill, $color, $amount] = $row;
        $tab = self::tab($list);
        $extra = ReferenceListsPage::EXTRA[$tab] ?? null;
        $errors = [];
        if (! $tab) {
            $errors[] = [0, self::notOneOf($list, self::names())];
        }

        $key = $tab.':'.ArabicText::normalize($name);
        if ($name === '') {
            $errors[] = [1, msg('E-001')];
        } elseif ($error = self::tooLong($name, ReferenceListsPage::NAME_MAX)) {
            $errors[] = [1, $error];
        } elseif ($tab && (isset($seen[$key]) || ReferenceListsPage::TABS[$tab][0]::nameTaken($name))) {
            $errors[] = [1, msg('E-014')];
        }
        $seen[$key] = true;

        if ($extra === 'name_en' && ($error = self::tooLong($nameEn, ReferenceListsPage::NAME_MAX))) {
            $errors[] = [2, $error];
        }
        if ($extra === 'auto_fill' && $fill !== '' && self::byName(self::fills(), $fill) === null) {
            $errors[] = [3, self::notOneOf($fill, self::fills())];
        }
        if ($extra === 'color' && $color !== '' && ! preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            $errors[] = [4, self::notOneOf($color, [ReferenceListsPage::DEFAULT_COLOR])];
        }
        if ($extra === 'amount' && $amount !== '' && Money::parse(self::amount($amount)) === null) {
            $errors[] = [5, msg('E-004')];
        }

        return $errors;
    }

    public function commit(array $row): void
    {
        [$list, $name, $nameEn, $fill, $color, $amount] = $row;
        $tab = self::tab($list);
        $model = ReferenceListsPage::TABS[$tab][0];

        $model::create(['name' => $name, 'sort' => $model::nextSort(), 'is_active' => true, ...match (ReferenceListsPage::EXTRA[$tab] ?? null) {
            'name_en' => ['name_en' => self::orNull($nameEn)],
            'auto_fill' => ['auto_fill' => $fill === '' ? null : AutoFill::cases()[self::byName(self::fills(), $fill)]],
            'color' => ['color' => $color === '' ? ReferenceListsPage::DEFAULT_COLOR : strtolower($color)],
            'amount' => ['default_amount_fils' => $amount === '' ? null : Money::parse(self::amount($amount))],
            default => [],
        }]);
    }

    /** @return array<string, string> tab => its name */
    private static function names(): array
    {
        return array_map(fn ($t) => $t[1], ReferenceListsPage::TABS);
    }

    /** @return list<string> */
    private static function fills(): array
    {
        return array_map(fn (AutoFill $f) => $f->label(), AutoFill::cases());
    }

    private static function tab(string $list): ?string
    {
        $keys = array_keys(self::names());
        $i = self::byName(array_values(self::names()), $list);

        return $i === null ? null : $keys[$i];
    }
}
