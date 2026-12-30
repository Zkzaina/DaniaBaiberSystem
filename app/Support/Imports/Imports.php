<?php

namespace App\Support\Imports;

/**
 * The SET-08 kinds that can be imported now, in the prototype's order. Only built kinds are offered (review change):
 * customers, freelancers, items (US-026), products (US-027) and upcoming bookings (US-015-b). The others are Leen's
 * request of 30-12-2026: every list whose records a person types in a form.
 */
final class Imports
{
    /** @var array<string, class-string<ImportKind>> */
    public const KINDS = [
        'customers' => CustomersImport::class,
        'freelancers' => FreelancersImport::class,
        'items' => ItemsImport::class,
        'products' => ProductsImport::class,
        'bookings' => BookingsImport::class,
        'suppliers' => SuppliersImport::class,
        'services' => ServicesImport::class,
        'koshas' => KoshasImport::class,
        'packages' => PackagesImport::class,
        'purchases' => PurchasesImport::class,
        'income' => IncomeImport::class,
        'expenses' => ExpensesImport::class,
        'lists' => ReferenceListsImport::class,
    ];

    public const MAX_ROWS = 5000;

    public const MAX_KB = 10 * 1024;

    public static function has(?string $type): bool
    {
        return $type !== null && array_key_exists($type, self::KINDS);
    }

    public static function make(string $type): ImportKind
    {
        return new (self::KINDS[$type]);
    }
}
