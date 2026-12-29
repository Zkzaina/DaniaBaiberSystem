<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\TransportType;
use App\Models\Booking;
use App\Models\BookingContractElement;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * US-044-a · copy a booking to a new date (BKG-17, BR-03A, WF-22). An event or a rental is copied into a new draft that
 * opens in its form (BKG-17 #1); a henna or a sale opens its create form pre-filled and saves nothing until «حفظ» (review
 * change 22-12-2026). The copy is the new booking's own: its creator and follower are the current user (so the commission
 * follows the copier), it has a new number, and it sends no message (AC-1) and takes no payment, security, fine, status,
 * warehouse task, review link or message history (BKG-17 «لا يُنسخ أبداً»).
 */
final class BookingCopy
{
    /** The copy window handles events and rentals; a henna and a sale go to their own create forms (see formSource()). */
    public static function viaWindow(Booking $b): bool
    {
        return in_array($b->type, [BookingType::Event, BookingType::Rental], true);
    }

    /**
     * The booking a create form copies from: ?copy={id} when it exists and is of the form's type. The forms pre-fill
     * what the source holds and leave the date to the user.
     */
    public static function formSource(BookingType $type): ?Booking
    {
        $id = request()->query('copy');
        if (! ctype_digit((string) $id)) {
            return null;
        }

        return Booking::query()->whereKey((int) $id)->where('type', $type->value)->first();
    }

    /**
     * Makes the new draft. $data: new_date (CarbonImmutable: the event day or the new pickup day), start and end
     * («HH:MM», events only; null keeps the source's times), event_type_id (events), lines, team and elements (the
     * BKG-17 checkboxes, events for the team and the elements).
     *
     * @param  array{new_date: CarbonImmutable, start: ?string, end: ?string, event_type_id: ?int, lines: bool, team: bool, elements: bool}  $data
     *
     * @throws Refusal E-904 when the source is gone, E-001 without an event type, E-007 when the end is not after the start.
     */
    public static function create(Booking $source, array $data, User $by): Booking
    {
        return DB::transaction(function () use ($source, $data, $by) {
            $src = Booking::query()->lockForUpdate()->find($source->id);
            if ($src === null) {
                throw new Refusal(['E-904', []]);
            }
            $isEvent = $src->type === BookingType::Event;
            $newDay = $data['new_date']->setTimezone(AmmanTime::ZONE)->startOfDay();

            // the days the copy moves by: the event day, or the pickup day of a rental (its return moves by the same days)
            $oldDay = CarbonImmutable::parse(($isEvent ? $src->event_date : $src->delivery_at)?->toDateString() ?? $newDay->toDateString(), AmmanTime::ZONE);
            $days = (int) round(($newDay->getTimestamp() - $oldDay->getTimestamp()) / 86400);

            $attrs = [
                'number' => BookingNumbers::next(),
                'type' => $src->type,
                'status' => BookingStatus::Draft,
                'branch_id' => $src->branch_id,
                'customer_id' => $src->customer_id,
                'venue' => $src->venue,
                'map_url' => $src->map_url,
                'address' => $src->address,
                'delivery_method' => $src->delivery_method,
                'delivery_address' => $src->delivery_address,
                'notes' => $src->notes,
                'final_price_fils' => $src->final_price_fils,
                'final_price_edited' => $src->final_price_edited,
                'responsible_user_id' => $by->id,
                'created_by' => $by->id,
                'copied_from_id' => $src->id,
            ];

            if ($isEvent) {
                $startHm = $data['start'] ?? $src->starts_at?->format('H:i');
                $endHm = $data['end'] ?? $src->ends_at?->format('H:i');
                $sourceNextDay = $src->ends_at && $src->event_date && $src->ends_at->toDateString() > $src->event_date->toDateString();
                if ($startHm !== null && $endHm !== null && $endHm <= $startHm && ! $sourceNextDay) {
                    throw new Refusal(['E-007', []]);
                }
                $nextDay = $startHm !== null && $endHm !== null && $endHm <= $startHm;
                $attrs += [
                    'event_type_id' => $data['event_type_id'] ?? throw new Refusal(['E-001', []]),
                    'event_date' => $newDay->toDateString(),
                    'starts_at' => $startHm !== null ? $newDay->setTimeFromTimeString($startHm) : null,
                    'ends_at' => $endHm !== null ? $newDay->addDays($nextDay ? 1 : 0)->setTimeFromTimeString($endHm) : null,
                ];
            } else {
                // a rental keeps its times and moves its pickup and return by the same days
                $attrs += [
                    'event_type_id' => $src->event_type_id,
                    'event_date' => $newDay->toDateString(),
                    'starts_at' => $src->starts_at?->addDays($days),
                    'ends_at' => $src->ends_at?->addDays($days),
                    'delivery_at' => $src->delivery_at?->addDays($days),
                    'return_at' => $src->return_at?->addDays($days),
                ];
            }

            $copy = Booking::create($attrs);

            if ($isEvent && $data['team']) {
                $rows = array_map(fn (array $r) => [...$r, 'id' => null], BookingTeam::rowsOf($src));
                BookingTeam::syncDraft($copy, $rows, $by);   // a draft sends no message and makes no payable (BR-033)
                $driver = BookingTransport::driverOf($src);
                BookingTransport::set($copy, $src->transport_type ?? TransportType::None, $driver ? BookingTransport::keyOf($driver) : null, $by);
            }

            if ($isEvent && $data['elements']) {
                foreach ($src->contractElements as $e) {
                    BookingContractElement::create(['booking_id' => $copy->id, 'element_id' => $e->element_id, 'value' => $e->value, 'sort' => $e->sort]);
                }
            }

            if ($data['lines']) {
                $rows = array_map(fn (array $r) => self::lineForCopy($r, $days), BookingLines::rowsOf($src));
                BookingLines::syncDraft($copy, $rows, $by, true);
            }

            Audit::log('copy', $copy, [Audit::row('نُسخ من', null, $src->number)], $by);

            return $copy->fresh();
        });
    }

    /**
     * A line of the source as a new one: no id, its made-to-order date and supplier dates moved by the same days, and a
     * supplier item starts «مطلوب» and not confirmed (US-034-c), as a new line does.
     */
    private static function lineForCopy(array $r, int $days): array
    {
        $r['id'] = null;
        if (! empty($r['due'])) {
            $r['due'] = CarbonImmutable::parse($r['due'], AmmanTime::ZONE)->addDays($days)->toDateString();
        }
        foreach (['pickup', 'back'] as $key) {
            if (! empty($r[$key])) {
                $r[$key] = CarbonImmutable::parse($r[$key], AmmanTime::ZONE)->addDays($days)->format('Y-m-d H:i');
            }
        }
        if (! empty($r['supplier'])) {
            $r['ext_status'] = 'ordered';
        }

        return $r;
    }
}
