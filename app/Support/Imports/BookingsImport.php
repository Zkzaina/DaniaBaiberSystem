<?php

namespace App\Support\Imports;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\LineType;
use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\TransactionDirection;
use App\Enums\TransactionStatus;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\InventoryItem;
use App\Models\Kosha;
use App\Models\Product;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use App\Support\AmmanTime;
use App\Support\ArabicText;
use App\Support\Audit;
use App\Support\BookingBalance;
use App\Support\BookingNumbers;
use App\Support\ConfirmationEffects;
use App\Support\Digits;
use App\Support\Money;
use App\Support\Phone;
use App\Support\TransactionNumbers;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * «الحجوزات القادمة» (US-015-b, prototype columns agreed by Zeina on 24-12-2026). Each valid row becomes, in one
 * transaction: the customer (found by phone, or added), a «مؤكد» booking marked is_imported, its lines priced from
 * the branch prices, the amount already paid as a confirmed «رصيد افتتاحي» payment outside the boxes (A-91, its own
 * kind and method so US-083 gives it no points, A-108), and the confirmation effects without any message, N-17 or
 * commission (ConfirmationEffects).
 *
 * Skipped with the prototype's temporary texts (team decision 12): a date before today, a line not in the catalogue,
 * an unknown responsible user.
 */
class BookingsImport extends ImportKind
{
    /** Where a line name is looked up, in the prototype's order. US-025 adds packages first. */
    public const CATALOGUE = [
        LineType::Service->value => Service::class,
        LineType::Kosha->value => Kosha::class,
        LineType::InventoryItem->value => InventoryItem::class,
        LineType::Product->value => Product::class,
    ];

    private const TYPES = ['مناسبة' => BookingType::Event, 'تأجير' => BookingType::Rental];

    public function label(): string
    {
        return 'الحجوزات القادمة';
    }

    public function screen(): string
    {
        return 'BKG-01';
    }

    public function columns(): array
    {
        return ['نوع الحجز', 'نوع المناسبة', 'الفرع', 'اسم العميل', 'رقم العميل', 'التاريخ', 'من', 'إلى', 'المكان', 'السعر النهائي', 'المدفوع', 'البنود', 'الموظفة المسؤولة'];
    }

    public function help(): array
    {
        return [
            ['نوع الحجز', 'مناسبة أو تأجير'],
            ['نوع المناسبة', 'للمناسبة: '.EventType::choices()->pluck('name')->implode('، ')],
            ['الفرع', Branch::choices()->pluck('name')->implode('، ')],
            ['التاريخ', 'dd/mm/yyyy، اليوم أو بعده'],
            ['البنود', 'بأسماء الكتالوج: «الاسم × الكمية» مفصولة بـ ؛'],
            ['السعر النهائي', 'مبلغ أكبر من صفر'],
            ['المدفوع', 'يُسجَّل دفعة «رصيد افتتاحي» مؤكدة خارج الصناديق'],
            ['الموظفة المسؤولة', 'اختياري؛ اسمها كما في «المستخدمون»'],
        ];
    }

    /**
     * The confirmed event and rental bookings from today on. A line with no catalogue row (a supplier item, another
     * request) and the package's own line are left out: the template takes catalogue names, and a package's contents
     * are lines of their own.
     */
    public function rows(): iterable
    {
        $bookings = Booking::query()
            ->whereIn('type', array_values(self::TYPES))->where('status', BookingStatus::Confirmed)
            ->where('list_at', '>=', CarbonImmutable::today(AmmanTime::ZONE))
            ->with(['branch', 'customer', 'eventType', 'responsible', 'items'])->orderBy('list_at')->orderBy('id');
        $time = fn ($at) => $at ? AmmanTime::time($at->format('H:i')) : '';

        foreach ($bookings->lazy(500) as $b) {
            $rental = $b->type === BookingType::Rental;
            yield [
                array_search($b->type, self::TYPES, true), (string) $b->eventType?->name, (string) $b->branch?->name,
                (string) $b->customer?->name, Phone::format($b->customer?->phone), AmmanTime::date($b->list_at),
                $time($rental ? $b->delivery_at : $b->starts_at), $time($rental ? $b->return_at : $b->ends_at), (string) $b->venue,
                Money::forInput((int) $b->final_price_fils), Money::forInput((int) $b->paid_fils),
                $b->items->filter(fn ($i) => isset(self::CATALOGUE[$i->line_type->value]))->sortBy('sort_order')
                    ->map(fn ($i) => $i->name_snapshot.' × '.$i->qty)->implode('؛ '),
                (string) $b->responsible?->name,
            ];
        }
    }

    /**
     * The row as the template means it: the booking type and the event type written in each other's column are put
     * back, the amounts lose their currency, and «لا يوجد» or «-» is an empty cell.
     */
    private static function tidy(array $row): array
    {
        $type = fn (string $cell) => array_find_key(self::TYPES, fn ($t, $name) => ArabicText::normalize($name) === ArabicText::normalize($cell));

        if (! $type($row[0]) && self::eventTypeId($row[0]) && $type($row[1]) === 'مناسبة') {
            [$row[0], $row[1]] = [$row[1], $row[0]];
        } elseif (! $type($row[0]) && self::eventTypeId($row[0]) && self::eventTypeId($row[0]) === self::eventTypeId($row[1])) {
            $row[0] = 'مناسبة';
        }
        $row[0] = $type($row[0]) ?? $row[0];
        foreach ([9, 10] as $i) {
            $row[$i] = self::amount($row[$i]);
        }
        foreach ([10, 11, 12] as $i) {
            $row[$i] = in_array(ArabicText::normalize($row[$i]), array_map(ArabicText::normalize(...), ['لا يوجد', 'لا شيء', '-', '—']), true) ? '' : $row[$i];
        }

        return $row;
    }

    public function check(array $row, array &$seen): array
    {
        [$type, $eventType, $branch, $name, $phone, $date, $from, $to, , $price, $paid, $lines, $user] = self::tidy($row);
        $errors = [];

        $t = self::TYPES[$type] ?? null;
        if (! $t) {
            $errors[] = [0, self::notOneOf($type, array_keys(self::TYPES))];
        }
        if ($t === BookingType::Event && ! self::eventTypeId($eventType)) {
            $errors[] = [1, self::notOneOf($eventType, EventType::choices()->pluck('name')->all())];
        }
        if (! self::branchId($branch)) {
            $errors[] = [2, self::notOneOf($branch, Branch::choices()->pluck('name')->all())];
        }
        if ($name === '' && $phone === '') {
            $errors[] = [3, msg('E-001')];
        } elseif (mb_strlen($name) > 100) {
            $errors[] = [3, msg('E-009', ['الحد' => 100])];
        }
        if ($phone !== '' && ! Phone::parse($phone)) {
            $errors[] = [4, msg('E-002')];
        }

        $d = AmmanTime::parseDate($date);
        if (! $d) {
            $errors[] = [5, msg($date === '' ? 'E-001' : 'E-005')];
        } elseif ($d->lt(CarbonImmutable::today(AmmanTime::ZONE))) {
            $errors[] = [5, msg('IMP-PAST')];
        }
        if ($from !== '' && ! AmmanTime::parseTime($from)) {
            $errors[] = [6, msg('E-006')];
        }
        if ($to !== '' && ! AmmanTime::parseTime($to)) {
            $errors[] = [7, msg('E-006')];
        }

        $priceFils = Money::parse($price);
        if ($price === '') {
            $errors[] = [9, msg('E-001')];
        } elseif ($priceFils === null || $priceFils <= 0) {
            $errors[] = [9, msg('E-003')];
            $priceFils = null;
        }
        if ($paid !== '') {
            $paidFils = Money::parse($paid);
            if ($paidFils === null || $paidFils < 0) {
                $errors[] = [10, msg('E-004')];
            } elseif ($priceFils !== null && $paidFils > $priceFils) {
                $errors[] = [10, msg('E-102', ['المتبقي' => Money::number($priceFils)])];
            }
        }

        foreach (self::lines($lines) as [$lineName, $qty]) {
            if (! self::find($lineName)) {
                $errors[] = [11, msg('IMP-NOCAT', ['الاسم' => $lineName])];
            } elseif ($qty < 1) {
                $errors[] = [11, msg('E-008')];
            }
        }

        if ($user !== '' && ! self::userId($user)) {
            $errors[] = [12, msg('IMP-NOUSER')];
        }

        return $errors;
    }

    public function commit(array $row): void
    {
        [$type, $eventType, $branch, $name, $phone, $date, $from, $to, $venue, $price, $paid, $lines, $user] = self::tidy($row);
        $by = $this->user;
        $t = self::TYPES[$type];
        $branchId = self::branchId($branch);
        $day = AmmanTime::parseDate($date);
        $at = fn (string $cell, string $default) => $day->setTimeFromTimeString(AmmanTime::parseTime($cell) ?? $default);
        $responsible = $user !== '' ? self::userId($user) : $by?->id;

        $this->created[] = DB::transaction(function () use ($t, $eventType, $branchId, $name, $phone, $day, $from, $to, $at, $venue, $price, $paid, $lines, $responsible, $by) {
            $times = $t === BookingType::Event
                ? self::eventTimes($day, $from, $to)
                : ['delivery_at' => $at($from, '12:00'), 'return_at' => $at($to, '12:00')];

            $b = Booking::create([
                'number' => BookingNumbers::next(),
                'type' => $t,
                'status' => BookingStatus::Confirmed,
                'branch_id' => $branchId,
                'customer_id' => self::customer($name, $phone)->id,
                'event_type_id' => $t === BookingType::Event ? self::eventTypeId($eventType) : null,
                'event_date' => $day->toDateString(),
                'venue' => $venue !== '' ? mb_substr($venue, 0, 255) : null,
                'final_price_fils' => (int) Money::parse($price),
                'notes' => 'مستورد من ملف إكسل',
                'responsible_user_id' => $responsible,
                'created_by' => $responsible,
                'is_imported' => true,
                ...$times,
            ]);

            foreach (self::lines($lines) as $i => [$lineName, $qty]) {
                [$lineType, $item] = self::find($lineName);
                $unit = (int) ($item->priceFor($branchId) ?? 0);
                $b->items()->create([
                    'line_type' => $lineType, 'ref_id' => $item->id, 'name_snapshot' => $item->name, 'qty' => $qty,
                    'unit_price_fils' => $unit, 'total_fils' => $unit * $qty, 'sort_order' => $i + 1,
                ]);
            }

            $amount = $paid !== '' ? (int) Money::parse($paid) : 0;
            if ($amount > 0) {
                self::openingPayment($b, $amount, $by);
            }

            ConfirmationEffects::apply($b, $by);

            return $b->id;
        });
    }

    /** The confirmed «رصيد افتتاحي» entry and payment, on the booking's branch but outside every box (A-91). */
    private static function openingPayment(Booking $b, int $amount, ?User $by): void
    {
        $now = CarbonImmutable::now(AmmanTime::ZONE);
        $tx = Transaction::create([
            'number' => TransactionNumbers::next(),
            'direction' => TransactionDirection::In,
            'kind' => PaymentKind::Opening->value,
            'method' => PaymentMethod::Opening,
            'amount_fils' => $amount,
            'branch_id' => $b->branch_id,
            'tx_at' => $now,
            'box_date' => $now->toDateString(),
            'booking_id' => $b->id,
            'status' => TransactionStatus::Confirmed,
            'created_by' => $by?->id ?? $b->created_by,
            'confirmed_by' => $by?->id ?? $b->created_by,
            'confirmed_at' => $now,
        ]);
        BookingPayment::create([
            'booking_id' => $b->id,
            'branch_id' => $b->branch_id,
            'kind' => PaymentKind::Opening,
            'method' => PaymentMethod::Opening,
            'amount_fils' => $amount,
            'paid_at' => $now,
            'received_by' => $by?->id ?? $b->created_by,
            'transaction_id' => $tx->id,
        ]);
        BookingBalance::refresh($b);

        Audit::log(Audit::PAYMENT, $b, [
            Audit::row('النوع', null, PaymentKind::Opening->label()),
            Audit::row('المبلغ', null, Money::format($amount)),
            Audit::row('طريقة الدفع', null, PaymentMethod::Opening->label()),
            Audit::row('رقم القيد', null, $tx->number),
        ], $by);
    }

    /** starts_at and ends_at when given; an end at or before the start is on the next day (A-22). */
    private static function eventTimes(CarbonImmutable $day, string $from, string $to): array
    {
        $start = ($f = AmmanTime::parseTime($from)) ? $day->setTimeFromTimeString($f) : null;
        $end = ($e = AmmanTime::parseTime($to)) ? $day->setTimeFromTimeString($e) : null;
        if ($start && $end && $end->lte($start)) {
            $end = $end->addDay();
        }

        return ['starts_at' => $start, 'ends_at' => $end];
    }

    /** The customer with this number, or a new one (BR-100: WhatsApp follows the phone). */
    private static function customer(string $name, string $phone): Customer
    {
        $parsed = $phone !== '' ? Phone::parse($phone) : null;

        return ($parsed ? Customer::query()->where('phone', $parsed)->first() : null)
            ?? Customer::query()->create(['name' => $name !== '' ? $name : null, 'phone' => $parsed, 'whatsapp' => $parsed]);
    }

    /** @return list<array{0: string, 1: int}> «الاسم × الكمية» parts separated by «؛» (no quantity = 1) */
    private static function lines(string $cell): array
    {
        $out = [];
        foreach (preg_split('/[؛;]/u', $cell) as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }
            $bits = array_map('trim', preg_split('/[×x]/u', $part, 2));
            $qty = isset($bits[1]) ? (Digits::quantity($bits[1]) ?? 0) : 1;
            $out[] = [$bits[0], $qty];
        }

        return $out;
    }

    /** @return array{0: LineType, 1: Model}|null the first active catalogue row with this name */
    private static function find(string $name): ?array
    {
        $folded = ArabicText::normalize($name);
        foreach (self::CATALOGUE as $type => $class) {
            $row = $class::query()->where('is_active', true)->where('name_search', $folded)->first();
            if ($row) {
                return [LineType::from($type), $row];
            }
        }

        return null;
    }

    private static function branchId(string $name): ?int
    {
        return self::byName(Branch::choices()->pluck('name', 'id')->all(), $name);
    }

    private static function eventTypeId(string $name): ?int
    {
        return self::byName(EventType::choices()->pluck('name', 'id')->all(), $name);
    }

    private static function userId(string $name): ?int
    {
        return self::byName(User::query()->where('is_active', true)->where('role', '!=', Role::WH->value)->pluck('name', 'id')->all(), $name);
    }
}
