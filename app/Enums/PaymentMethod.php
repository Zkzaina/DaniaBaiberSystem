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
}
