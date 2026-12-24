<?php

namespace App\Enums;

/** A purchase order and its shipment (one record, A-80): SUP-04 «حالة الاستلام», WH-04 for the shipment. */
enum PurchaseStatus: string
{
    case Awaiting = 'awaiting';
    case Received = 'received';
    case Cancelled = 'cancelled';

    /** The order's label (SUP-04, SUP-05). */
    public function label(): string
    {
        return match ($this) {
            self::Awaiting => 'منتظر الاستلام',
            self::Received => 'مستلم',
            self::Cancelled => 'ملغى',
        };
    }

    /** The shipment's label (WH-04, US-059). */
    public function shipmentLabel(): string
    {
        return match ($this) {
            self::Awaiting => 'منتظرة',
            self::Received => 'مستلمة',
            self::Cancelled => 'ملغاة',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Awaiting => 'st-pending',
            self::Received => 'st-ok',
            self::Cancelled => 'st-void',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return array_combine(array_column(self::cases(), 'value'), array_map(fn (self $s) => $s->label(), self::cases()));
    }
}
