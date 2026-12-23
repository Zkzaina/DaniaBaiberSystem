<?php

namespace App\Enums;

/** Booking status (FSD 6.1.1; labels in lang/ar/statuses.php «booking»). Transitions belong to each story. */
enum BookingStatus: string
{
    case Draft = 'draft';
    case Confirmed = 'confirmed';
    case Postponed = 'postponed';
    case Delivered = 'delivered';
    case Returned = 'returned';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
}
