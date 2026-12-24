<?php

namespace App\Enums;

/** customer_credit_ledger.direction (FSD §10): money added to the customer's credit, or taken from it. */
enum CreditDirection: string
{
    case In = 'in';
    case Out = 'out';
}
