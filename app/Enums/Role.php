<?php

namespace App\Enums;

/** The four roles (BR-001, FSD §4.1), stored as in the FSD data dictionary: sa, admin, employee, warehouse. */
enum Role: string
{
    case SA = 'sa';
    case AD = 'admin';
    case EM = 'employee';
    case WH = 'warehouse';

    /** The role's name on screen (prototype). */
    public function label(): string
    {
        return match ($this) {
            self::SA => 'مدير النظام',
            self::AD => 'المديرة',
            self::EM => 'الموظفة',
            self::WH => 'موظف المستودع',
        };
    }

    /** The page after sign-in (FSD §4.2): SA and AD → DSH-01, EM → DSH-02, WH → WH-01. */
    public function homeRoute(): string
    {
        return match ($this) {
            self::SA, self::AD => 'dsh01',
            self::EM => 'dsh02',
            self::WH => 'wh01',
        };
    }
}
