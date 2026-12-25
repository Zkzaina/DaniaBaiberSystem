<?php

namespace App\Enums;

/**
 * BKG-07 #24 «تغيير الحالة» (US-047, WF-64): the state of a made-to-order product line. One step at a time, in this order:
 * «مطلوب» → «قيد التجهيز» → «جاهز» → «مُسلَّم». A line that is delivered has no next state.
 */
enum ProductStatus: string
{
    case Ordered = 'ordered';
    case InPreparation = 'in_preparation';
    case Ready = 'ready';
    case Delivered = 'delivered';

    public function label(): string
    {
        return match ($this) {
            self::Ordered => 'مطلوب',
            self::InPreparation => 'قيد التجهيز',
            self::Ready => 'جاهز',
            self::Delivered => 'مُسلَّم',
        };
    }

    /** The one state offered next (WF-64), or null when the line is delivered. */
    public function next(): ?self
    {
        return match ($this) {
            self::Ordered => self::InPreparation,
            self::InPreparation => self::Ready,
            self::Ready => self::Delivered,
            self::Delivered => null,
        };
    }
}
