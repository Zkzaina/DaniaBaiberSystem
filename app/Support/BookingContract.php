<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\FineStatus;
use App\Enums\LineType;
use App\Enums\TransactionStatus;
use App\Models\Booking;
use App\Models\BookingFine;
use App\Models\BookingItem;
use App\Models\Branch;
use App\Models\ContractElement;
use Illuminate\Support\Collection;

/**
 * What the contract of a booking shows (DOC-01, US-052), and the only place it is read from. The customer keeps a copy,
 * so nothing here ever reads a cost, a payable, a supplier, a team member or a profit (BR-071): find() names every
 * column it takes, and a new one is added only when the contract itself needs it.
 *
 * The active fines stand beside «السعر النهائي» (US-039) and the security deposit has its own part (US-038).
 */
final class BookingContract
{
    private const BOOKING = [
        'id', 'number', 'type', 'status', 'branch_id', 'customer_id', 'event_type_id', 'event_date', 'starts_at', 'ends_at',
        'list_at', 'postponed_without_date', 'venue', 'map_url', 'delivery_method', 'delivery_address', 'delivery_at', 'return_at',
        'final_price_fils', 'responsible_user_id', 'contract_terms_snapshot',
    ];

    private const LINE = ['id', 'booking_id', 'parent_line_id', 'line_type', 'name_snapshot', 'qty', 'kosha_options', 'delivery_due_at'];

    /** The booking with only what its contract shows; null when it does not exist or was deleted. */
    public static function find(int $id): ?Booking
    {
        return Booking::query()->select(self::BOOKING)->with([
            'branch:id,name,address_ar,whatsapp',
            'customer:id,name,phone',
            'eventType:id,name',
            'responsible:id,name',
            'contractElements:id,booking_id,element_id,value,sort',
            'items' => fn ($q) => $q->select(self::LINE)->orderBy('sort_order')->orderBy('id'),
        ])->find($id);
    }

    /** @return array<string, mixed> the data of print.contract, for a booking read with find() */
    public static function data(Booking $b): array
    {
        return [
            'b' => $b,
            'branch' => $b->branch ?? Branch::query()->orderBy('sort')->first(['id', 'name', 'address_ar', 'whatsapp']),
            'watermark' => self::watermark($b),
            'details' => self::details($b),
            'elements' => $b->type === BookingType::Event ? self::elements($b) : null,
            'lines' => $b->type === BookingType::Henna ? null : self::lines($b),
            'fines' => self::fines($b),
            'due' => BookingBalance::due($b),
            'payments' => self::payments($b),
            'paid' => BookingBalance::paid($b),
            'moved' => BookingBalance::moved($b->id),
            'remaining' => BookingBalance::remaining($b),
            'security' => in_array($b->type, [BookingType::Event, BookingType::Rental], true),
            'deposit' => self::deposit($b),
            'terms' => ContractTerms::of($b),
        ];
    }

    /** A-83: a draft, a cancelled booking, and a booking postponed with no new date. Any other prints with no mark. */
    public static function watermark(Booking $b): ?string
    {
        return match (true) {
            $b->status === BookingStatus::Draft, $b->status === BookingStatus::Cancelled => $b->status->label(),
            $b->status === BookingStatus::Postponed && ($b->postponed_without_date || ! $b->list_at) => $b->status->label(),
            default => null,
        };
    }

    /**
     * «بيانات الحجز»: the type and the event type, then the dates of the booking's type, then the place.
     *
     * @return array<string, string> label => value, «—» when it was not entered
     */
    private static function details(Booking $b): array
    {
        $at = fn (?\DateTimeInterface $d) => $d ? AmmanTime::date($d).' '.AmmanTime::time($d->format('H:i')) : '—';
        $time = fn (\DateTimeInterface $d) => AmmanTime::time($d->format('H:i'));
        $day = $b->starts_at ?? $b->event_date;
        $handover = $b->delivery_method === 'delivery' ? rtrim('توصيل — '.$b->delivery_address, ' —') : 'استلام من الفرع';

        return [
            'نوع الحجز' => $b->type->label(),
            'نوع المناسبة' => $b->eventType?->name ?? '—',
            ...match ($b->type) {
                BookingType::Rental => ['التسليم' => $at($b->delivery_at), 'الإرجاع' => $at($b->return_at), 'طريقة التسليم' => $handover],
                BookingType::Sale => ['التاريخ' => $day ? AmmanTime::date($day) : '—', 'طريقة التسليم' => $handover],
                default => [
                    'التاريخ' => $day ? AmmanTime::dayLabel($day) : '—',
                    'الوقت' => $b->starts_at ? $time($b->starts_at).($b->ends_at ? ' – '.$time($b->ends_at) : '') : '—',
                ],
            },
            ...($b->venue ? ['المكان' => $b->venue] : []),
            ...($b->map_url ? ['رابط الموقع' => $b->map_url] : []),
        ];
    }

    /**
     * «عناصر الحفل» (BR-044): every element of the SET-04 list in its order, with the details entered for the booking
     * («✓» when it was added with none, as the prototype), or null for one that was not added («لا ينطبق»). An element
     * disabled since stays on the bookings that hold it (A-58).
     *
     * @return list<array{name: string, value: ?string}>
     */
    private static function elements(Booking $b): array
    {
        $own = $b->contractElements->keyBy('element_id');

        return ContractElement::query()
            ->where(fn ($q) => $q->where('is_active', true)->orWhereIn('id', $own->keys()))
            ->ordered()->get(['id', 'name'])
            ->map(fn (ContractElement $e) => ['name' => $e->name, 'value' => $own->has($e->id) ? ($own[$e->id]->value ?: '✓') : null])
            ->all();
    }

    /**
     * «البنود»: every line with its quantity and details, a package's contents right under it. Supplier items and
     * other requests by name only; no line shows a price (A-82, and the prototype's decision log). External payments
     * are not lines of the booking, so they never come here.
     *
     * @return list<array{name: string, qty: string, details: string, kid: bool}>
     */
    private static function lines(Booking $b): array
    {
        $contents = $b->items->filter(fn (BookingItem $l) => $l->parent_line_id && $b->items->contains('id', $l->parent_line_id))->groupBy('parent_line_id');
        $kids = $contents->flatten()->pluck('id');

        return $b->items->whereNotIn('id', $kids)
            ->flatMap(fn (BookingItem $l) => [self::line($l, false), ...$contents->get($l->id, collect())->map(fn (BookingItem $c) => self::line($c, true))])
            ->values()->all();
    }

    private static function line(BookingItem $l, bool $kid): array
    {
        $details = array_filter([
            $l->kosha_options,
            $kid ? 'ضمن الباقة' : null,
            $l->line_type === LineType::Package ? 'باقة' : null,
            $l->line_type === LineType::Product && $l->delivery_due_at ? 'حسب الطلب، التسليم '.AmmanTime::date($l->delivery_due_at) : null,
        ]);

        return [
            'name' => $l->name_snapshot,
            'qty' => $l->line_type === LineType::OtherRequest ? '—' : (string) $l->qty,
            'details' => implode(' · ', $details) ?: '—',
            'kid' => $kid,
        ];
    }

    /**
     * «غرامة: {النوع}», one line per active fine: with the final price they add up to «الإجمالي المستحق».
     *
     * @return list<array{type: string, amount: int}>
     */
    private static function fines(Booking $b): array
    {
        return BookingFine::query()->where('booking_id', $b->id)->where('status', FineStatus::Active->value)
            ->with('violationType:id,name')->orderBy('id')->get(['id', 'violation_type_id', 'amount_fils'])
            ->map(fn (BookingFine $f) => ['type' => (string) $f->violationType?->name, 'amount' => (int) $f->amount_fils])
            ->all();
    }

    /**
     * «التأمين»: the amount, the type and the state (prototype: returned, reduced by the fines taken from it, or held).
     *
     * @return array<string, string>|null label => value; null when the booking has no deposit
     */
    private static function deposit(Booking $b): ?array
    {
        $s = SecurityDeposits::current($b);
        if ($s === null) {
            return null;
        }
        $deducted = SecurityDeposits::deducted($s);

        return [
            'المبلغ' => money((int) $s->amount_fils),
            'النوع' => $s->type->label(),
            'الحالة' => match (true) {
                $s->refunded_at !== null => 'مُرجَع',
                $deducted > 0 => 'مخصوم منه '.money($deducted),
                default => 'محتجز',
            },
        ];
    }

    /** Confirmed and pending payments in time order, without the cancelled ones: they add up to «المدفوع». */
    private static function payments(Booking $b): Collection
    {
        return $b->payments()
            ->whereHas('transaction', fn ($t) => $t->where('status', '!=', TransactionStatus::Cancelled->value))
            ->with('transaction:id,status')->orderBy('paid_at')->orderBy('id')
            ->get(['id', 'booking_id', 'transaction_id', 'paid_at', 'kind', 'method', 'amount_fils']);
    }
}
