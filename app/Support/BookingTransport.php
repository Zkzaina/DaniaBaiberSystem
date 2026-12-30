<?php

namespace App\Support;

use App\Enums\PersonType;
use App\Enums\Role;
use App\Enums\TransportType;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\Freelancer;
use App\Models\FreelancerRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The transport of an event booking (US-037-c, BKG-07 #34 and BKG-03 fields 18–19, BR-048): none, a ride app, or a
 * driver. A driver is one assignment of the team with the role «سائق», which bookings.driver_assignment_id points at.
 *
 * - options(): who can drive: freelancers with the role «سائق» first, then the active AD and EM (review change).
 * - set(): the one place that changes the transport. Changing or clearing the driver removes the old driver's
 *   assignment through BookingTeam::remove() (N-04 when it was sent, its unpaid payable cancelled). A new driver who is
 *   a user gets an assignment now with amount 0 (N-27 when confirmed); a freelancer must already have one, made in
 *   BKG-09 with his amount (the window opens with the role «سائق»).
 * - Drivers are not checked against other bookings: the same driver can serve two bookings at one time (BR-048, AC-4).
 *
 * A driver is a key «freelancer:12» or «user:5» (the person, not the assignment), so the choice survives a new row.
 */
final class BookingTransport
{
    /** The SET-04 role of a driver, matched by its folded name (BR-054). */
    public const ROLE = 'سائق';

    /**
     * The people who can drive, in the order the picker shows them: freelancers with the driver role, then the active
     * internal users (AD and EM).
     *
     * @return list<array{key: string, name: string, kind: string, person_id: int}>
     */
    public static function options(): array
    {
        $role = self::roleRow();
        $freelancers = $role
            ? Freelancer::assignable()->whereHas('roles', fn ($q) => $q->whereKey($role->id))->get()
            : collect();
        $users = User::query()->where('is_active', true)->whereIn('role', [Role::AD, Role::EM])->orderBy('name')->get();

        return [
            ...$freelancers->map(fn (Freelancer $f) => self::option(PersonType::Freelancer->value, $f->id, $f->name))->all(),
            ...$users->map(fn (User $u) => self::option(PersonType::User->value, $u->id, $u->name))->all(),
        ];
    }

    /** Splits a key «kind:id»; null when it is not one. */
    public static function parseKey(?string $key): ?array
    {
        if ($key === null || ! str_contains($key, ':')) {
            return null;
        }
        [$kind, $id] = explode(':', $key, 2);
        if (! in_array($kind, [PersonType::Freelancer->value, PersonType::User->value], true) || ! ctype_digit($id) || (int) $id === 0) {
            return null;
        }

        return ['kind' => $kind, 'person_id' => (int) $id];
    }

    public static function keyOf(BookingAssignment $a): string
    {
        return $a->person_type->value.':'.($a->person_type === PersonType::Freelancer ? $a->freelancer_id : $a->user_id);
    }

    /** The team assignment that drives the booking, or null (none, or a ride app). */
    public static function driverOf(Booking $b): ?BookingAssignment
    {
        if ($b->driver_assignment_id === null) {
            return null;
        }

        return BookingAssignment::query()->with(['freelancer:id,name', 'user:id,name', 'role:id,name'])->find($b->driver_assignment_id);
    }

    /** Whether a team row has the driver role (folded name, as E-113 compares roles). */
    public static function isDriverRole(?string $name): bool
    {
        return $name !== null && ArabicSearch::fold($name) === ArabicSearch::fold(self::ROLE);
    }

    /** The usual fee of a freelancer for the driver role, in fils (BR-051), or null. */
    public static function usualFee(string $kind, int $personId): ?int
    {
        if ($kind !== PersonType::Freelancer->value) {
            return null;
        }
        $folded = ArabicSearch::fold(self::ROLE);
        $fee = Freelancer::query()->whereKey($personId)->first()?->roles()->get()
            ->first(fn (FreelancerRole $r) => ArabicSearch::fold($r->name) === $folded)?->pivot?->usual_fee_fils;

        return $fee === null ? null : (int) $fee;
    }

    /**
     * Sets the transport of a booking (BKG-07 #34 and BKG-03 saving). A driver is required when the type is driver:
     * E-001 under the driver field otherwise.
     *
     * @throws ValidationException
     */
    public static function set(Booking $b, TransportType $type, ?string $key, User $actor): void
    {
        if ($type === TransportType::Driver && self::parseKey($key) === null) {
            throw ValidationException::withMessages(['driver' => msg('E-001')]);
        }

        DB::transaction(function () use ($b, $type, $key, $actor) {
            $fresh = Booking::query()->lockForUpdate()->findOrFail($b->id);
            BookingTeam::refuseClosed($fresh->status);
            $old = self::driverOf($fresh);
            $oldText = self::text($fresh->transport_type ?? TransportType::None, $old);

            $new = $type === TransportType::Driver ? self::driverAssignment($fresh, $key, $actor) : null;
            if ($old && (! $new || $new->id !== $old->id)) {
                // the old driver leaves the team: BookingTeam writes its own line and clears the link
                BookingTeam::remove($fresh, $old, $actor);
                $oldText = self::text(TransportType::None, null);
            }

            $fresh->forceFill(['transport_type' => $type, 'driver_assignment_id' => $new?->id])->save();

            $newText = self::text($type, $new);
            if ($oldText !== $newText) {
                Audit::log(Audit::UPDATE, $fresh, [Audit::row('تعديل المواصلات', $oldText, $newText)], $actor);
            }
        });
    }

    /**
     * The driver's assignment: the one the team already has with the role «سائق», or a new one for an internal user
     * (amount 0). A freelancer without one is an error here: BKG-09 adds him first.
     */
    private static function driverAssignment(Booking $b, string $key, User $actor): BookingAssignment
    {
        ['kind' => $kind, 'person_id' => $id] = self::parseKey($key);

        $found = $b->assignments()->with(['role:id,name'])->get()->first(fn (BookingAssignment $a) => self::isDriverRole($a->role?->name)
            && $a->person_type->value === $kind
            && (int) ($kind === PersonType::Freelancer->value ? $a->freelancer_id : $a->user_id) === $id);
        if ($found) {
            return $found;
        }

        if ($kind === PersonType::User->value) {
            return BookingTeam::save($b, null, [
                'kind' => $kind, 'person_id' => $id, 'role' => self::ROLE, 'amount' => '0', 'color_id' => null, 'note' => null,
            ], $actor);
        }

        throw ValidationException::withMessages(['driver' => msg('E-001')]);
    }

    /** The text of a transport in an audit line or on the page: «بدون», «تطبيق نقل» or «سائق: الاسم». */
    public static function text(TransportType $type, ?BookingAssignment $driver): string
    {
        if ($type !== TransportType::Driver) {
            return $type->label();
        }
        $name = $driver === null ? '' : (string) ($driver->person_type === PersonType::Freelancer ? $driver->freelancer?->name : $driver->user?->name);

        return $name === '' ? 'سائق' : 'سائق: '.$name;
    }

    /** The driver role, as SET-04 has it (folded name), or null. */
    private static function roleRow(): ?FreelancerRole
    {
        return FreelancerRole::query()->whereRaw(ArabicSearch::sql('name').' = ?', [ArabicSearch::fold(self::ROLE)])->first();
    }

    /** @return array{key: string, name: string, kind: string, person_id: int} */
    private static function option(string $kind, int $id, string $name): array
    {
        return ['key' => $kind.':'.$id, 'name' => $name, 'kind' => $kind, 'person_id' => $id];
    }
}
