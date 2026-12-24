<?php

namespace App\Enums;

/** CUS-02 field 5 «مصدر العميل» (BR-100): the five values of the FSD, in its order. */
enum CustomerSource: string
{
    case Instagram = 'instagram';
    case WhatsApp = 'whatsapp';
    case Visit = 'visit';
    case Referral = 'referral';
    case Website = 'website';

    public function label(): string
    {
        return match ($this) {
            self::Instagram => 'إنستغرام',
            self::WhatsApp => 'واتساب',
            self::Visit => 'زيارة',
            self::Referral => 'توصية',
            self::Website => 'الموقع',
        };
    }

    /** @return array<string, string> value => label, for the select */
    public static function options(): array
    {
        return array_column(array_map(fn (self $s) => [$s->value, $s->label()], self::cases()), 1, 0);
    }
}
