<?php

namespace App\Enums;

/** The kinds of a loyalty points line (ERD customer_points_ledger.kind). Only earned is written so far (US-083). */
enum PointsKind: string
{
    case Earned = 'earned';                       // US-083: a confirmed payment of the booking
    case Redeemed = 'redeemed';                   // US-084: points paid into a booking
    case ReturnedPayment = 'returned_payment';    // US-086-a: a points payment cancelled
    case Deducted = 'deducted';                   // US-086-a: points taken back
    case ReturnedBooking = 'returned_booking';    // US-086-a: a booking cancelled

    /** The movement's name, used when a line has no note. */
    public function label(): string
    {
        return match ($this) {
            self::Earned => 'مكتسبة',
            self::Redeemed => 'مستخدمة',
            self::ReturnedPayment => 'إرجاع بعد إلغاء دفعة',
            self::Deducted => 'خصم',
            self::ReturnedBooking => 'إرجاع بعد إلغاء حجز',
        };
    }
}
