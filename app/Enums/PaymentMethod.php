<?php

namespace App\Enums;

/** Payment method (FSD §10 booking_payments.method). Only cash, cliq and bank move a box (BR-094). */
enum PaymentMethod: string
{
    case Cash = 'cash';
    case Cliq = 'cliq';
    case Bank = 'bank';
    case CustomerCredit = 'customer_credit';
    case LoyaltyPoints = 'loyalty_points';
    case FromSecurity = 'from_security';

    /** «رصيد افتتاحي»: paid before the system, on an imported booking (US-015-b, A-91); outside the boxes. */
    case Opening = 'opening';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'نقداً',
            self::Cliq => 'كليك',
            self::Bank => 'تحويل بنكي',
            self::CustomerCredit => 'رصيد العميل',
            self::LoyaltyPoints => 'نقاط الولاء',
            self::FromSecurity => 'من التأمين',
            self::Opening => 'رصيد افتتاحي',
        };
    }

    /** Whether the money goes into a branch box (BR-094); the others are outside the boxes (FSD §6.8). */
    public function movesBox(): bool
    {
        return in_array($this, [self::Cash, self::Cliq, self::Bank], true);
    }
}
