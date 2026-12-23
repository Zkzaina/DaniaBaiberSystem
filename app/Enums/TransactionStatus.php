<?php

namespace App\Enums;

/** Transaction status (FSD 6.6.1; labels in lang/ar/statuses.php «revenue»). */
enum TransactionStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';
}
