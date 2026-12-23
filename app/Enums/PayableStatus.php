<?php

namespace App\Enums;

/** Payable status (FSD §10 payables.status; labels in lang/ar/statuses.php «payable»). */
enum PayableStatus: string
{
    case Due = 'due';
    case Paid = 'paid';
    case Cancelled = 'cancelled';
}
