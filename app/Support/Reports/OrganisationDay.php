<?php

namespace App\Support\Reports;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\TransportType;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\OrganizationCategory;
use App\Support\BookingAgenda;
use App\Support\Organisation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * ORG-02 · إصدار التنظيمات (US-051): the day's arrangements sheet, the one place its rows and columns come from.
 *
 * Rules (FSD BR-043, BR-045, BR-047, BR-146, A-24, A-57 and the team review of 22-12-2026):
 *  - rows are the event bookings confirmed or completed on the day (by the local start date in Asia/Amman, an event that
 *    ends after midnight stays on its start day); drafts, cancelled bookings and bookings postponed without a date are left
 *    out; a branch filter applies; sort by start time, then by booking number; «رقم الحفلة» is the position;
 *  - a category column shows only when some party of the day has a value for it, in the SET-04 order; a party without a
 *    value for a shown column reads «لا ينطبق»;
 *  - the people of a party are grouped by costume colour, «بدون لون» last; a party with nobody shows «بدون فري لانسر»;
 *    the driver is shown under «المواصلات» only and is not counted;
 *  - the «لباس الفرقة» section and «المشاركون اليوم» count each person once for the day;
 *  - the arrangement's own time and venue, or the defaults of a booking that was never saved (US-050);
 *  - no amounts and no phone numbers.
 */
final class OrganisationDay
{
    public const NOT_APPLICABLE = 'لا ينطبق';

    public const NOBODY = 'بدون فري لانسر';

    public const NO_COLOUR = 'بدون لون';

    /**
     * @return array{
     *     date: CarbonImmutable, branchId: ?int,
     *     parties: list<array{number: int, booking: string, bookingId: int, label: string, time: string, people: list<array{colour: string, names: list<string>}>, nobody: bool, transport: string, values: array<int, string>}>,
     *     categories: list<array{id: int, name: string}>,
     *     dress: list<array{colour: string, names: list<string>}>,
     *     participants: int,
     *     empty: bool
     * }
     */
    public static function build(CarbonImmutable $day, ?int $branchId = null): array
    {
        $bookings = self::bookingsOf($day, $branchId);

        $parties = [];
        $seen = [];          // person key => true: each person counts once for the day
        $dress = [];         // colour name => [sort, person key => name]
        $usedCategories = []; // category id => true, when some party has a value for it

        foreach ($bookings->values() as $i => $b) {
            $state = Organisation::state($b);
            $crew = self::crewOf($b);

            $people = [];
            foreach ($crew as $a) {
                $colour = $a->costumeColor?->name ?? self::NO_COLOUR;
                $name = self::nameOf($a);
                $role = (string) ($a->role?->name ?? '');
                $people[$colour][] = $role === '' ? $name : $name.' ('.$role.')';

                $key = self::personKey($a);
                $seen[$key] = true;
                if ($a->costumeColor !== null) {
                    $dress[$colour]['sort'] = $a->costumeColor->sort;
                    $dress[$colour]['names'][$key] = $name;
                }
            }

            $values = [];
            foreach ($state['lines'] as $line) {
                if ($line['value'] === '') {
                    continue;
                }
                $values[$line['category_id']] = $line['value'];
                $usedCategories[$line['category_id']] = true;
            }

            $parties[] = [
                'number' => $i + 1,
                'booking' => (string) $b->number,
                'bookingId' => $b->id,
                'label' => (string) ($b->customer?->name ?? $b->eventType?->name ?? '—'),
                'time' => $state['time'],
                'people' => self::orderColours($people),
                'nobody' => $crew->isEmpty(),
                'transport' => self::transportOf($b),
                'values' => $values,
            ];
        }

        $categories = $usedCategories === []
            ? collect()
            : OrganizationCategory::query()->whereIn('id', array_keys($usedCategories))
                ->orderBy('sort')->orderBy('id')->get(['id', 'name']);

        return [
            'date' => $day,
            'branchId' => $branchId,
            'parties' => $parties,
            'categories' => $categories->map(fn (OrganizationCategory $c) => ['id' => $c->id, 'name' => (string) $c->name])->values()->all(),
            'dress' => self::dressOf($dress),
            'participants' => count($seen),
            'empty' => $parties === [],
        ];
    }

    /** The counted event bookings of the day, in the sheet's order. */
    public static function bookingsOf(CarbonImmutable $day, ?int $branchId): Collection
    {
        $query = Booking::query()
            ->where('type', BookingType::Event->value)
            ->whereIn('status', [BookingStatus::Confirmed->value, BookingStatus::Completed->value])
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId));

        return BookingAgenda::between($query, $day, $day)
            ->with([
                'customer:id,name', 'eventType:id,name',
                'assignments.freelancer:id,name', 'assignments.user:id,name',
                'assignments.role:id,name', 'assignments.costumeColor:id,name,sort',
            ])
            ->orderBy('starts_at')->orderBy('number')
            ->get();
    }

    /** The team without the driver: a driver is shown under «المواصلات» only (the review of 22-12-2026). */
    private static function crewOf(Booking $b): Collection
    {
        $driver = $b->transport_type === TransportType::Driver ? $b->driver_assignment_id : null;

        return $b->assignments->reject(fn (BookingAssignment $a) => $driver !== null && $a->id === $driver)->values();
    }

    private static function transportOf(Booking $b): string
    {
        if ($b->transport_type !== TransportType::Driver) {
            return $b->transport_type === TransportType::App ? TransportType::App->label() : self::NOT_APPLICABLE;
        }

        $driver = $b->assignments->firstWhere('id', $b->driver_assignment_id);

        return $driver === null ? 'سائق' : (self::nameOf($driver) ?: 'سائق');
    }

    private static function nameOf(BookingAssignment $a): string
    {
        return (string) ($a->freelancer?->name ?? $a->user?->name ?? '');
    }

    private static function personKey(BookingAssignment $a): string
    {
        return $a->freelancer_id !== null ? 'freelancer:'.$a->freelancer_id : 'user:'.$a->user_id;
    }

    /**
     * @param  array<string, list<string>>  $people
     * @return list<array{colour: string, names: list<string>}>
     */
    private static function orderColours(array $people): array
    {
        $rows = [];
        foreach ($people as $colour => $names) {
            $rows[] = ['colour' => (string) $colour, 'names' => $names];
        }
        usort($rows, fn ($x, $y) => ($x['colour'] === self::NO_COLOUR) <=> ($y['colour'] === self::NO_COLOUR));

        return $rows;
    }

    /**
     * @param  array<string, array{sort?: int, names: array<string, string>}>  $dress
     * @return list<array{colour: string, names: list<string>}>
     */
    private static function dressOf(array $dress): array
    {
        uasort($dress, fn ($x, $y) => ($x['sort'] ?? 0) <=> ($y['sort'] ?? 0));

        $rows = [];
        foreach ($dress as $colour => $entry) {
            $rows[] = ['colour' => (string) $colour, 'names' => array_values($entry['names'])];
        }

        return $rows;
    }
}
