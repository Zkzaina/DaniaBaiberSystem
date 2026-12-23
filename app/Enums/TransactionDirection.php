<?php

namespace App\Enums;

/** Money in (revenue) or out (FSD §10 transactions.direction). */
enum TransactionDirection: string
{
    case In = 'in';
    case Out = 'out';
}
