<?php

namespace App\Enums;

/** Booking type (FSD §10 bookings.type, BR-021). */
enum BookingType: string
{
    case Event = 'event';
    case Rental = 'rental';
    case Henna = 'henna';
    case Sale = 'sale';

    /** As the prototype names the types (US-020, CUS-03 «الحجوزات»). */
    public function label(): string
    {
        return match ($this) {
            self::Event => 'مناسبة',
            self::Rental => 'تأجير أغراض',
            self::Henna => 'رسم حنة',
            self::Sale => 'بيع منتجات',
        };
    }
}
