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
    case SecurityRefund = 'security_refund';   // US-038: the refund of a security deposit (FIN-02 «رد تأمين»)

    /** The type's name on FIN-02 (US-066): an internal staff member's fee is «مستخدم» (A-39). */
    public function label(): string
    {
        return match ($this) {
            self::Freelancer => 'فري لانسر',
            self::UserAssignment => 'مستخدم',
            self::ExternalPayment => 'دفعة خارجية',
            self::ExternalStock => 'مخزون خارجي',
            self::Purchase => 'أمر شراء',
            self::Standalone => 'مصروف مستقل',
            self::SecurityRefund => 'رد تأمين',
        };
    }
}
