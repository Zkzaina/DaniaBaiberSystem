<?php

namespace App\Enums;

/** How the team gets to the venue (FSD BKG-03 field 18, BR-048): none, a driver from the team, or a ride app. */
enum TransportType: string
{
    case None = 'none';
    case Driver = 'driver';
    case App = 'app';

    public function label(): string
    {
        return match ($this) {
            self::None => 'بدون',
            self::Driver => 'سائق',
            self::App => 'تطبيق نقل',
        };
    }
}
