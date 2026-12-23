<?php

namespace App\Enums;

/** What a payable is for (FSD §10 payables.type). */
enum PayableType: string
{
    case Freelancer = 'freelancer';
    case UserAssignment = 'user_assignment';
    case ExternalPayment = 'external_payment';
    case ExternalStock = 'external_stock';
    case Purchase = 'purchase';
    case Standalone = 'standalone';
}
