<?php

namespace App\Enums;

/** commissions.kind (FSD §10). */
enum CommissionKind: string
{
    case Commission = 'commission';
    case Henna = 'henna';
    case Adjustment = 'adjustment';
}
