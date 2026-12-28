<?php

namespace App\Support;

use App\Enums\AutoFill;
use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\PersonType;
use App\Exceptions\VersionConflict;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\BookingOrganization;
use App\Models\BookingOrganizationValue;
use App\Models\OrganizationCategory;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * ORG-01 · التنظيمات (US-050): the arrangement details of an event booking, in one place.
 *
 * Rules (FSD and the team review of 22-12-2026):
 *  - only event bookings have arrangements (BR-041); a henna, rental or sale is refused on the server;
 *  - a completed or cancelled booking is read only (A-27): save() refuses it with E-118;
 *  - nothing is stored as a default (team review): until the form is saved, the time and the auto-filled line (a category
 *    flagged «تعبئة تلقائية من المكان») come live from the booking;
 *  - one category per booking (E-201), each line needs a value (E-001) and at most 500 characters (E-009);
 *  - a save writes one «تعديل التنظيمات» line per added, changed or removed line, and sends no message (S-201).
 */
final class Organisation
{
    public const MAX_TIME = 255;

    public const MAX_VALUE = 500;

    public static function eligible(Booking $b): bool
    {
        return $b->type === BookingType::Event;
    }

    public static function readOnly(Booking $b): bool
    {
        return in_array($b->status, [BookingStatus::Completed, BookingStatus::Cancelled], true);
    }

    /** «{البداية} – {النهاية}» from the booking (BR-042), or the start alone when there is no end. */
    public static function defaultTime(Booking $b): string
    {
        if ($b->starts_at === null) {
            return '';
        }

        $start = AmmanTime::time($b->starts_at->setTimezone(AmmanTime::ZONE)->format('H:i'));
        if ($b->ends_at === null) {
            return $start;
        }

        return $start.' – '.AmmanTime::time($b->ends_at->setTimezone(AmmanTime::ZONE)->format('H:i'));
    }

    /**
     * What the form shows: the time, the venue of the booking, the category lines in «الترتيب» order and the version it
     * opened. Lines of a category that was disabled later stay, with their value (A-58).
     *
     * @return array{time: string, defaultTime: string, venue: string, version: int, lines: list<array{category_id: int, name: string, active: bool, auto: bool, value: string}>}
     */
    public static function state(Booking $b): array
    {
        $org = BookingOrganization::query()->where('booking_id', $b->id)->first();
        $defaultTime = self::defaultTime($b);
        $venue = (string) ($b->venue ?? '');

        if ($org === null) {
            // nothing saved yet: the categories that fill themselves from the venue, with the venue as their value
            $lines = OrganizationCategory::query()->where('is_active', true)
                ->where('auto_fill', AutoFill::Venue->value)->orderBy('sort')->orderBy('id')->get()
                ->map(fn (OrganizationCategory $c) => [
                    'category_id' => $c->id, 'name' => $c->name, 'active' => true, 'auto' => true, 'value' => $venue,
                ])->values()->all();

            return ['time' => $defaultTime, 'defaultTime' => $defaultTime, 'venue' => $venue, 'version' => 0, 'lines' => $lines];
        }

        $lines = $org->values()->with('category')->get()
            ->sortBy(fn (BookingOrganizationValue $v) => [$v->category->sort, $v->category->id])
            ->map(fn (BookingOrganizationValue $v) => [
                'category_id' => $v->category_id,
                'name' => (string) $v->category->name,
                'active' => (bool) $v->category->is_active,
                'auto' => $v->category->auto_fill === AutoFill::Venue,
                'value' => (string) $v->value,
            ])->values()->all();

        return [
            'time' => $org->time_text ?? $defaultTime,
            'defaultTime' => $defaultTime,
            'venue' => $venue,
            'version' => (int) $org->version,
            'lines' => $lines,
        ];
    }

    /**
     * The team of the booking for the «الفريق» section: name, role, costume colour (null = no colour), read only.
     *
     * @return Collection<int, array{name: string, role: string, colour: ?string}>
     */
    public static function team(Booking $b): Collection
    {
        return BookingAssignment::query()->where('booking_id', $b->id)
            ->with(['freelancer:id,name', 'user:id,name', 'role:id,name', 'costumeColor:id,name,color'])
            ->orderBy('id')->get()
            ->map(fn (BookingAssignment $a) => [
                'name' => (string) ($a->person_type === PersonType::Freelancer ? $a->freelancer?->name : $a->user?->name),
                'role' => (string) ($a->role?->name ?? ''),
                'colour' => $a->costumeColor?->name,
                'hex' => $a->costumeColor?->color,
            ]);
    }

    /**
     * Saves the whole form. $lines are [category_id, value] in the order shown; $time null or empty falls back to the
     * booking's time. $opened is the version the form opened (0 when nothing was saved).
     *
     * @param  list<array{category_id: int, value: string}>  $lines
     *
     * @throws VersionConflict someone saved since the form opened (E-905)
     * @throws Refusal a rule fails (E-904, E-118, E-201, E-001, E-009)
     */
    public static function save(Booking $b, ?string $time, array $lines, int $opened, User $user): void
    {
        if (! self::eligible($b)) {
            throw new Refusal(['E-904', []]);
        }
        if (self::readOnly($b)) {
            throw new Refusal(['E-118', []]);
        }

        $time = $time === null || trim($time) === '' ? null : trim($time);
        if ($time !== null && mb_strlen($time) > self::MAX_TIME) {
            throw new Refusal(['E-009', ['الحد' => (string) self::MAX_TIME]]);
        }

        $clean = [];
        foreach ($lines as $line) {
            $id = (int) $line['category_id'];
            $value = trim((string) $line['value']);
            if (array_key_exists($id, $clean)) {
                throw new Refusal(['E-201', []]);
            }
            if ($value === '') {
                throw new Refusal(['E-001', []]);
            }
            if (mb_strlen($value) > self::MAX_VALUE) {
                throw new Refusal(['E-009', ['الحد' => (string) self::MAX_VALUE]]);
            }
            $clean[$id] = $value;
        }

        DB::transaction(function () use ($b, $time, $clean, $opened, $user) {
            // the booking row is locked first, so two saves of one booking run one after the other (also when none exists yet)
            Booking::query()->whereKey($b->id)->lockForUpdate()->value('id');

            $org = BookingOrganization::query()->where('booking_id', $b->id)->lockForUpdate()->first();
            $stored = $org ? (int) $org->version : 0;
            if ($stored !== $opened) {
                throw new VersionConflict;
            }

            $oldValues = $org ? $org->values()->pluck('value', 'category_id')->all() : [];
            $names = OrganizationCategory::query()
                ->whereIn('id', array_values(array_unique([...array_keys($oldValues), ...array_keys($clean)])))
                ->pluck('name', 'id')->all();

            $rows = [];
            $oldTime = $org?->time_text ?? self::defaultTime($b);
            $newTime = $time ?? self::defaultTime($b);
            if ($oldTime !== $newTime) {
                $rows[] = Audit::row('الوقت', $oldTime, $newTime);
            }
            foreach (array_values(array_unique([...array_keys($oldValues), ...array_keys($clean)])) as $id) {
                $old = $oldValues[$id] ?? null;
                $new = $clean[$id] ?? null;
                if ($old !== $new) {
                    $rows[] = Audit::row((string) ($names[$id] ?? 'تصنيف'), $old, $new);
                }
            }

            if ($org === null) {
                $org = new BookingOrganization(['booking_id' => $b->id, 'party_no' => 1, 'time_text' => $time]);
                $org->save();
            } else {
                $org->time_text = $time;
                $org->saveAtVersion($opened);
            }

            $org->values()->whereNotIn('category_id', array_keys($clean))->delete();
            foreach ($clean as $id => $value) {
                BookingOrganizationValue::query()->updateOrCreate(
                    ['organization_id' => $org->id, 'category_id' => $id],
                    ['value' => $value],
                );
            }

            // one «تعديل التنظيمات» line per changed line (team review)
            foreach ($rows as $row) {
                Audit::log('org_edit', $b, [$row], $user);
            }
        });
    }
}
