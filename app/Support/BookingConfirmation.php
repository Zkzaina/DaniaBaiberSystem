<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\LineType;
use App\Models\Booking;
use App\Models\User;

/**
 * The one confirmation action of a draft (FSD 6.1.1, BR-032): «حفظ وتأكيد» in BKG-03 (US-036) and the first
 * payment in BKG-10 (US-035) both go through here.
 * - missing(): the fields required to confirm (BKG-03 «حقول التأكيد الإلزامية», BKG-05), named for E-124.
 * - confirm(): the status becomes «مؤكد», then ConfirmationEffects runs «آثار التأكيد» (US-036b).
 */
final class BookingConfirmation
{
    /** @return list<string> the Arabic names of the missing fields, in the form's order */
    public static function missing(Booking $b): array
    {
        $missing = [];
        if (! $b->branch_id) {
            $missing[] = 'الفرع';
        }
        if ($b->type === BookingType::Event) {
            if (! $b->event_type_id) {
                $missing[] = 'نوع المناسبة';
            }
            if (! $b->event_date) {
                $missing[] = 'التاريخ';
            }
            if (! $b->starts_at) {
                $missing[] = 'وقت البداية';
            }
            if (! $b->ends_at) {
                $missing[] = 'وقت النهاية';
            }
            if (blank($b->venue)) {
                $missing[] = 'المكان';
            }
        }
        if ($b->type === BookingType::Rental) {
            if (! $b->delivery_at) {
                $missing[] = 'موعد الاستلام';
            }
            if (! $b->return_at) {
                $missing[] = 'موعد الإرجاع';
            }
            if (! $b->items()->where('line_type', LineType::InventoryItem->value)->exists()) {
                $missing[] = 'أغراض المخزون';
            }
        }
        if ((int) $b->final_price_fils <= 0) {
            $missing[] = 'السعر النهائي';
        }

        return $missing;
    }

    /** Call inside the transaction that holds the booking row locked. */
    public static function confirm(Booking $b, ?User $actor = null): void
    {
        $b->status = BookingStatus::Confirmed;
        $b->save();   // Audited: «تعديل» الحالة مسودة → مؤكد; Versioned: a new version

        ConfirmationEffects::apply($b, $actor ?? auth()->user());   // US-036b: tasks, stock, payables, commission, messages
    }
}
