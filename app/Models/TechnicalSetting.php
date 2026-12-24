<?php

namespace App\Models;

/**
 * A technical setting (SET-11, US-013): the same settings table, so that its audit lines read «الإعدادات التقنية»
 * and open SET-11 (AuditTrail::types()), while the general settings open SET-07.
 */
class TechnicalSetting extends Setting
{
    protected $table = 'settings';

    public function getMorphClass(): string
    {
        return self::class;
    }
}
