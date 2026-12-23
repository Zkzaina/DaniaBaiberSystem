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
}
