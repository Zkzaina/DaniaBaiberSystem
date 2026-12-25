<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Exceptions\VersionConflict;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\BookingExternalPayment;
use App\Models\BookingItem;
use App\Models\BookingPayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * US-044-b · delete a draft (BKG-07 #18, BR-006). A draft goes to the recycle bin (soft delete), never for good, and keeps
 * its booking number: the number's unique index covers deleted rows too. Its lines, team rows and external payments are
 * soft-deleted with the same time as the booking, so RecycleBin::restore() brings back exactly those (and no older ones).
 * The delete writes its own audit line («حذف», through the Audited trait).
 */
final class BookingDeletion
{
    /** «حذف المسودة» is offered on a draft with no payment at all (AC-2; a draft's first payment confirms it). */
    public static function canDelete(Booking $b): bool
    {
        return $b->status === BookingStatus::Draft && ! BookingPayment::query()->where('booking_id', $b->id)->exists();
    }

    /**
     * @throws VersionConflict E-905 when someone saved the booking after the window opened
     * @throws Refusal E-904 when the booking is gone, E-118 when it is not a draft or has a payment
     */
    public static function delete(Booking $booking, int $openedVersion, User $by): void
    {
        DB::transaction(function () use ($booking, $openedVersion) {
            $b = Booking::query()->whereKey($booking->id)->lockForUpdate()->first();
            if ($b === null) {
                throw new Refusal(['E-904', []]);
            }
            if ((int) $b->version !== $openedVersion) {
                throw new VersionConflict;
            }
            if (! self::canDelete($b)) {
                throw new Refusal(['E-118', []]);
            }

            $b->delete();   // the Audited trait writes the «حذف» line

            // the same time as the booking, read back from the database (second precision), so restore() matches it
            $at = Booking::withTrashed()->whereKey($b->id)->value('deleted_at');
            BookingItem::query()->where('booking_id', $b->id)->whereNull('deleted_at')->update(['deleted_at' => $at]);
            BookingAssignment::query()->where('booking_id', $b->id)->whereNull('deleted_at')->update(['deleted_at' => $at]);
            BookingExternalPayment::query()->where('booking_id', $b->id)->whereNull('deleted_at')->update(['deleted_at' => $at]);
        });
    }
}
