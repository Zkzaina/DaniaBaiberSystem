<?php

namespace App\Enums;

/** The type of a security deposit (BKG-11 «النوع»): a refundable deposit is returned net of fines (A-54). */
enum SecurityType: string
{
    case Refundable = 'refundable';
    case NonRefundable = 'non_refundable';

    public function label(): string
    {
        return match ($this) {
            self::Refundable => 'مسترد',
            self::NonRefundable => 'غير مسترد',
        };
    }
}
