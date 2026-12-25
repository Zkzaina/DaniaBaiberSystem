<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Exceptions\VersionConflict;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * BKG-16 «نقل المتابعة» (US-043): the one place that moves the follow-up of a booking (bookings.responsible_user_id). The
 * creator and the commission stay as they are (BR-039). US-005's bulk hand-over of a disabled staff member calls transfer()
 * for each of her bookings.
 */
final class BookingFollowUp
{
    /**
     * Who may follow a booking: active AD and EM users, except the current follower (BR-005, BKG-16 field 1).
     *
     * @return Collection<int, User>
     */
    public static function candidates(?Booking $b = null): Collection
    {
        return User::query()
            ->where('is_active', true)
            ->whereIn('role', [Role::AD->value, Role::EM->value])
            ->when($b, fn ($q) => $q->whereKeyNot($b->responsible_user_id))
            ->orderBy('name')
            ->get();
    }

    /**
     * Moves the follow-up to another user in one transaction, under a row lock. E-905 (VersionConflict) when the booking
     * changed since the window opened; E-118 for a finished or cancelled booking; E-904 for a user who may not follow it.
     * N-23 goes to the new follower after the commit, with the note when one is given. The note is not stored.
     *
     * @param  int|null  $openedVersion  the version the window opened with; null for a bulk hand-over (no window)
     *
     * @throws Refusal
     * @throws VersionConflict
     */
    public static function transfer(Booking $booking, int $toUserId, ?string $note, User $actor, ?int $openedVersion = null): void
    {
        $bookingId = $booking->id;
        $note = trim((string) $note);

        $target = null;
        $from = null;
        $number = null;

        DB::transaction(function () use ($bookingId, $toUserId, $actor, $openedVersion, &$target, &$from, &$number) {
            $b = Booking::query()->lockForUpdate()->find($bookingId);
            if ($b === null) {
                throw new Refusal(['E-904', []]);
            }
            if (in_array($b->status, [BookingStatus::Completed, BookingStatus::Cancelled], true)) {
                throw new Refusal(['E-118', []]);
            }

            $to = self::candidates($b)->firstWhere('id', $toUserId);
            if ($to === null) {
                throw new Refusal(['E-904', []]);
            }

            $from = $b->responsible?->name ?? '—';
            $b->responsible_user_id = $to->id;
            if ($openedVersion !== null) {
                $b->saveAtVersion($openedVersion);
            } else {
                $b->save();
            }

            Audit::log('transfer_follow', $b, [Audit::row('نقل متابعة', $from, $to->name)], $actor);

            $target = $to;
            $number = (string) $b->number;
        });

        // the note is left out of the vars when empty: the template then drops its «ملاحظة» part
        $vars = ['العدد' => '1', 'رقم_الحجز' => $number];
        if ($note !== '') {
            $vars['الملاحظة'] = $note;
        }

        $link = route('bkg07', $bookingId);
        DB::afterCommit(fn () => Notices::send($target, 'N-23', $vars, $link));
    }
}
