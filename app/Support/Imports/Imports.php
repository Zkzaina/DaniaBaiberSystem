<?php

namespace App\Support\Imports;

/**
 * The SET-08 kinds that can be imported now, in the prototype's order. Only built kinds are offered (review change):
 * customers and freelancers now; items and products after US-026 and US-027 (Zeina's decision), upcoming bookings with
 * US-015-b.
 */
final class Imports
{
    /** @var array<string, class-string<ImportKind>> */
    public const KINDS = [
        'customers' => CustomersImport::class,
        'freelancers' => FreelancersImport::class,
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
