<?php

namespace App\Enums;

/** Customer payment kind (FSD §10 booking_payments.kind; A-34 names deposit, payment and completion). */
enum PaymentKind: string
{
    case Deposit = 'deposit';
    case Payment = 'payment';
    case Completion = 'completion';
    case Fine = 'fine';
    case Henna = 'henna';
    case Sale = 'sale';
    case Opening = 'opening';
    case Security = 'security';   // US-038: the revenue entry of a security deposit (kind «تأمين»)

    public function label(): string
    {
        return match ($this) {
            self::Deposit => 'عربون',
            self::Payment => 'دفعة',
            self::Completion => 'تكملة',
            self::Fine => 'غرامة',
            self::Henna => 'رسم حنة',
            self::Sale => 'بيع منتج',
            self::Opening => 'رصيد افتتاحي',
            self::Security => 'تأمين',
        };
    }
}
