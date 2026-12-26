<?php

namespace App\Support\Reports;

use App\Enums\BookingType;
use App\Enums\LineType;
use App\Enums\WarehouseTaskType;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\BookingItem;
use App\Support\AmmanTime;
use App\Support\BookingAgenda;
use App\Support\BookingBalance;
use App\Support\Organisation;
use App\Support\Phone;
use App\Support\WarehouseTasks;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * RPT-02 · تقرير التنظيم اليومي (US-077): every booking of one day with its operational details, one card each, in
 * time order. The screen and the PDF both print what this class returns; nothing here reads a price, a cost or a fee
 * (BR-071, A-89). The remaining amount is included only when «إظهار المتبقي» is on.
 *
 * Rules (FSD BR-143, BR-146, A-24 and the review of 22-12-2026): the counted bookings of the day (no draft, no
 * cancelled booking, no booking postponed without a date), by the start in Asia/Amman; a branch and a type filter.
 */
final class DayReport
{
    /** The item groups of a card, in the prototype's order: label => the line types it holds. */
    public const LINE_GROUPS = [
        'kosha' => 'الكوشة',
        'package' => 'الباقة',
        'service' => 'الخدمات',
        'inventory_item' => 'أغراض التأجير',
        'product' => 'المنتجات',
        'external_item' => 'المخزون الخارجي',
    ];

    /**
     * @param  list<string>  $types  BookingType values; empty = every type
     * @return array{
     *     date: CarbonImmutable, branchId: ?int, cards: list<array<string, mixed>>, empty: bool
     * }
     */
    public static function build(CarbonImmutable $day, ?int $branchId, array $types, bool $showRemaining): array
    {
        $cards = self::bookingsOf($day, $branchId, $types)
            ->map(fn (Booking $b) => self::card($b, $showRemaining))
            ->values()
            ->all();

        return [
            'date' => $day,
            'branchId' => $branchId,
            'cards' => $cards,
            'empty' => $cards === [],
        ];
    }

    /** The counted bookings of the day, in the card order: by the start time, then by booking number. */
    public static function bookingsOf(CarbonImmutable $day, ?int $branchId, array $types): Collection
    {
        $query = Booking::query()
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->when($types !== [], fn ($q) => $q->whereIn('type', $types));

        return BookingAgenda::counted(BookingAgenda::between($query, $day, $day))
            ->with([
                'branch:id,name', 'customer:id,name,phone', 'eventType:id,name', 'responsible:id,name',
                'items.supplier:id,name',
                'assignments.freelancer:id,name,whatsapp', 'assignments.user:id,name,phone', 'assignments.role:id,name',
                'contractElements.element:id,name',
                'warehouseTasks',
            ])
            ->orderBy('list_at')->orderBy('number')
            ->get();
    }

    /** @return array<string, mixed> */
    private static function card(Booking $b, bool $showRemaining): array
    {
        $state = Organisation::state($b);

        return [
            'number' => (string) $b->number,
            'bookingId' => $b->id,
            'time' => self::timeOf($b),
            'type' => (string) $b->type->label(),
            'event' => $b->type === BookingType::Event ? (string) ($b->eventType?->name ?? '') : '',
            'status' => (string) $b->status->label(),
            'customer' => [
                'name' => (string) ($b->customer?->name ?? ''),
                'phone' => Phone::format($b->customer?->phone),
            ],
            'place' => (string) ($b->venue ?: $b->address ?: ''),
            'map' => (string) ($b->map_url ?? ''),
            'branch' => (string) ($b->branch?->name ?? ''),
            'responsible' => (string) ($b->responsible?->name ?? ''),
            'lines' => self::linesOf($b),
            'team' => $b->assignments->map(fn (BookingAssignment $a) => self::member($a))->values()->all(),
            'arrangements' => [
                'time' => $state['version'] > 0 ? (string) $state['time'] : '',
                'rows' => collect($state['lines'])
                    ->filter(fn (array $line) => $line['value'] !== '')
                    ->map(fn (array $line) => ['name' => $line['name'], 'value' => $line['value']])
                    ->values()->all(),
            ],
            'elements' => $b->contractElements
                ->filter(fn ($e) => trim((string) $e->value) !== '')
                ->map(fn ($e) => ['name' => (string) ($e->element?->name ?? ''), 'value' => (string) $e->value])
                ->values()->all(),
            'task' => self::taskOf($b),
            'notes' => (string) ($b->notes ?? ''),
            'remaining' => $showRemaining ? BookingBalance::remaining($b) : null,
        ];
    }

    /** «10:00 ص – 4:00 م»: the start and the end of the booking, in Amman time; «—» when it has no start. */
    private static function timeOf(Booking $b): string
    {
        if ($b->starts_at === null) {
            return '—';
        }

        $start = AmmanTime::time($b->starts_at->setTimezone(AmmanTime::ZONE)->format('H:i'));
        if ($b->ends_at === null) {
            return $start;
        }

        return $start.' – '.AmmanTime::time($b->ends_at->setTimezone(AmmanTime::ZONE)->format('H:i'));
    }

    /**
     * The item groups of the card: only the groups that have lines. A line's text is its name (with its quantity or its
     * options); a made-to-order product shows its delivery day, an external item its supplier and whether it is confirmed.
     *
     * @return list<array{label: string, items: list<array<string, mixed>>}>
     */
    private static function linesOf(Booking $b): array
    {
        $groups = [];
        foreach (self::LINE_GROUPS as $type => $label) {
            $items = $b->items
                ->filter(fn (BookingItem $i) => $i->line_type === LineType::from($type))
                ->map(fn (BookingItem $i) => self::lineOf($i))
                ->values()->all();

            if ($items !== []) {
                $groups[] = ['label' => $label, 'items' => $items];
            }
        }

        return $groups;
    }

    /** @return array{text: string, due: ?string, supplier: ?string, confirmed: ?bool} */
    private static function lineOf(BookingItem $i): array
    {
        $name = (string) $i->name_snapshot;
        $qty = (int) $i->qty;

        if ($i->line_type === LineType::Kosha) {
            $options = trim((string) ($i->kosha_options ?? ''));

            return ['text' => $name.($options !== '' ? ' ('.$options.')' : ''), 'due' => null, 'supplier' => null, 'confirmed' => null];
        }

        if ($i->line_type === LineType::Package) {
            return ['text' => $name, 'due' => null, 'supplier' => null, 'confirmed' => null];
        }

        if ($i->line_type === LineType::Service) {
            return ['text' => $qty > 1 ? $name.' × '.$qty : $name, 'due' => null, 'supplier' => null, 'confirmed' => null];
        }

        if ($i->line_type === LineType::Product) {
            return [
                'text' => $name.' × '.$qty,
                'due' => $i->delivery_due_at === null ? null : AmmanTime::date($i->delivery_due_at->setTimezone(AmmanTime::ZONE)),
                'supplier' => null,
                'confirmed' => null,
            ];
        }

        if ($i->line_type === LineType::ExternalItem) {
            return [
                'text' => $name.' × '.$qty,
                'due' => null,
                'supplier' => (string) ($i->supplier?->name ?? ''),
                'confirmed' => $i->supplier_confirmed_at !== null,
            ];
        }

        // inventory_item: the rental items
        return ['text' => $name.' × '.$qty, 'due' => null, 'supplier' => null, 'confirmed' => null];
    }

    /** @return array{role: string, name: string, phone: string, confirmed: bool} */
    private static function member(BookingAssignment $a): array
    {
        $person = $a->freelancer ?? $a->user;

        return [
            'role' => (string) ($a->role?->name ?? ''),
            'name' => (string) ($person?->name ?? ''),
            'phone' => Phone::format($a->freelancer !== null ? $a->freelancer->whatsapp : $a->user?->phone),
            'confirmed' => $a->confirmed_at !== null,
        ];
    }

    /** The booking's preparation task: its status, and «معدّلة» while it is open and was changed. */
    private static function taskOf(Booking $b): ?string
    {
        $task = $b->warehouseTasks->first(fn ($t) => $t->type === WarehouseTaskType::Prep);
        if ($task === null) {
            return null;
        }

        $label = (string) $task->status->label();

        return in_array('edit', WarehouseTasks::tags($task), true) ? $label.' · '.__('statuses.tag.edit') : $label;
    }
}
