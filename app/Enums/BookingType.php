<?php

namespace App\Enums;

/** Booking type (FSD §10 bookings.type, BR-021). */
enum BookingType: string
{
    case Event = 'event';
    case Rental = 'rental';
    case Henna = 'henna';
    case Sale = 'sale';
}
