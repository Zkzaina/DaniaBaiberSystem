<?php

namespace App\Enums;

/** «تعبئة تلقائية من» of an arrangement category (SET-04, BR-042): the booking value it follows. Null = «لا شيء». */
enum AutoFill: string
{
    case Venue = 'venue';
    case Time = 'time';

    public function label(): string
    {
        return match ($this) {
            self::Venue => 'المكان',
            self::Time => 'الوقت',
        };
    }
}
