<?php

namespace App\Enums;

/** How a fine is collected (BKG-12 field 4): now, from the security deposit, or later (A-49). */
enum FineCollection: string
{
    case Now = 'now';
    case FromSecurity = 'from_security';
    case Later = 'later';

    public function label(): string
    {
        return match ($this) {
            self::Now => 'قُبضت الآن',
            self::FromSecurity => 'خصم من التأمين',
            self::Later => 'تُقبض لاحقاً',
        };
    }
}
