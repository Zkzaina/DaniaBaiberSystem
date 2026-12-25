<?php

namespace App\Enums;

/** A fine is active until it is cancelled (A-50); a cancelled one stays listed and stops counting. */
enum FineStatus: string
{
    case Active = 'active';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'فعّالة',
            self::Cancelled => 'ملغاة',
        };
    }
}
