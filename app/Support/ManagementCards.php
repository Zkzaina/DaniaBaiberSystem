<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\ConfirmationStatus;
use App\Enums\LineType;
use App\Enums\PaymentMethod;
use App\Enums\ProductKind;
use App\Enums\TransactionDirection;
use App\Enums\TransactionStatus;
use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Livewire\Bookings\BookingsPage;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\BookingItem;
use App\Models\Branch;
use App\Models\CashClosing;
use App\Models\Message;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\WarehouseTask;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

/**
 * The ten cards of DSH-01 (US-062): each card's figure, its first rows, its «عرض الكل» link and its empty text, for
 * one branch or for all of them (the branch filter). The money figures follow FSD §9 (KPI-05 to KPI-08, KPI-14,
 * KPI-19): a movement counts on its box day, and a movement outside the boxes (credit, points, security, opening)
 * is left out.
 *
 * A row is an array: title, meta, when, at (for sorting), booking (Booking|null: opens BKG-07), phone (stored
 * number|null), money (text|null), pay (BKG-10 URL|null), lines (label => text, for the money card), red (bool).
 */
final class ManagementCards
{
    public const KEYS = ['today', 'next', 'nofl', 'unconf', 'unpaid', 'overdue', 'mto', 'failed', 'money', 'pending'];

    /** Rows a card shows before «عرض الكل». */
    private const SHOWN = 5;

    /** The branch of the filter as an id, or null for «الكل». */
    public static function scope(string $branch): ?int
    {
        return ctype_digit($branch) && (int) $branch > 0 ? (int) $branch : null;
    }

    public static function title(string $key): string
    {
        return match ($key) {
            'today' => 'مناسبات اليوم',
            'next' => 'القادمة خلال 7 أيام',
            'nofl' => 'بدون فري لانسر',
            'unconf' => 'غير مؤكد خلال '.Settings::int('alert_hours').' ساعة',
            'unpaid' => 'مبالغ غير محصّلة',
            'overdue' => 'أغراض مستحقة للإرجاع',
            'mto' => 'منتجات حسب الطلب مستحقة',
            'failed' => 'رسائل فاشلة',
            'money' => 'اليوم مالياً',
            'pending' => 'حركات بانتظار التأكيد',
            default => throw new InvalidArgumentException("Unknown DSH-01 card [{$key}]."),
        };
    }

    /**
     * @return array{key: string, title: string, big: string, bad: bool, count: int, rows: list<array<string, mixed>>, more: ?string, empty: string}
     */
    public static function for(string $key, ?int $branch): array
    {
        $now = CarbonImmutable::now(AmmanTime::ZONE);

        return match ($key) {
            'today' => self::today($now, $branch),
            'next' => self::next($now, $branch),
            'nofl' => self::noFreelancer($now, $branch),
            'unconf' => self::unconfirmed($now, $branch),
            'unpaid' => self::unpaid($now, $branch),
            'overdue' => self::overdue($now, $branch),
            'mto' => self::madeToOrder($now, $branch),
            'failed' => self::failed($now, $branch),
            'money' => self::money($now, $branch),
            'pending' => self::pending($branch),
            default => throw new InvalidArgumentException("Unknown DSH-01 card [{$key}]."),
        };
    }

    /** Card 1: the counted bookings dated today (FSD §9, group ح). */
    private static function today(CarbonImmutable $now, ?int $branch): array
    {
        $day = $now->startOfDay();
        $q = BookingAgenda::between(self::counted($branch), $day, $day);

        $rows = (clone $q)->with('customer:id,name')->orderBy('bookings.list_at')->orderBy('bookings.id')
            ->limit(self::SHOWN)->get()->map(fn (Booking $b) => self::bookingRow($b))->all();

        return self::card('today', (clone $q)->count(), self::list('today', $branch), $rows, 'لا توجد مناسبات اليوم.');
    }

    /** Card 2: the counted bookings from tomorrow to seven days on (KPI-19), grouped by day in the view. */
    private static function next(CarbonImmutable $now, ?int $branch): array
    {
        $day = $now->startOfDay();
        $q = BookingAgenda::between(self::counted($branch), $day->addDay(), $day->addDays(7));

        $rows = (clone $q)->with('customer:id,name')->orderBy('bookings.list_at')->orderBy('bookings.id')
            ->limit(self::SHOWN)->get()->map(fn (Booking $b) => self::bookingRow($b))->all();

        return self::card('next', (clone $q)->count(), self::list('up', $branch), $rows, 'لا توجد حجوزات قادمة خلال أسبوع.');
    }

    /**
     * Card 3: the confirmed events ahead with no assignment at all (BR-045, the same rule as the «بدون فري لانسر» tag).
     * The ones starting within SET-07's alert hours are red.
     */
    private static function noFreelancer(CarbonImmutable $now, ?int $branch): array
    {
        $soon = $now->addHours(Settings::int('alert_hours'));
        $q = BookingsPage::whereNoFreelancer(Booking::query())
            ->when($branch, fn (Builder $q, int $id) => $q->where('bookings.branch_id', $id));

        $red = (clone $q)->where('bookings.list_at', '<', $soon)->count();

        $rows = (clone $q)->with(['customer:id,name', 'responsible:id,name'])
            ->orderBy('bookings.list_at')->orderBy('bookings.id')->limit(self::SHOWN)->get()
            ->map(fn (Booking $b) => self::bookingRow($b, [
                'meta' => $b->number.' · المسؤولة: '.($b->responsible?->name ?? '—'),
                'red' => $b->list_at->lt($soon),
            ]))->all();

        return self::card('nofl', (clone $q)->count(), self::list('up', $branch, ['nofl']), $rows,
            'كل الحجوزات القادمة فيها فريق.', bad: $red > 0);
    }

    /**
     * Card 4: the team members and the suppliers' lines not yet confirmed (BR-162) on counted bookings that start
     * within SET-07's alert hours. Freelancers and suppliers get «اتصال» and «واتساب».
     */
    private static function unconfirmed(CarbonImmutable $now, ?int $branch): array
    {
        $ids = BookingAgenda::counted(Booking::query())
            ->where('bookings.list_at', '>=', $now)->where('bookings.list_at', '<', $now->addHours(Settings::int('alert_hours')))
            ->when($branch, fn (Builder $q, int $id) => $q->where('bookings.branch_id', $id))
            ->select('bookings.id');

        $team = BookingAssignment::query()
            ->where('confirmation_status', ConfirmationStatus::Unconfirmed->value)
            ->whereIn('booking_id', (clone $ids))
            ->with(['booking:id,number,type,list_at,customer_id,branch_id', 'booking.customer:id,name',
                'freelancer:id,name,whatsapp', 'user:id,name', 'role:id,name'])
            ->get()
            ->map(fn (BookingAssignment $a) => self::bookingRow($a->booking, [
                'title' => $a->freelancer?->name ?? $a->user?->name ?? '—',
                'meta' => ($a->role?->name ?? '—').' · '.$a->booking->number,
                'phone' => $a->freelancer?->whatsapp,
            ]));

        $supplier = BookingItem::query()
            ->where('line_type', LineType::ExternalItem->value)->whereNull('supplier_confirmed_at')
            ->whereIn('booking_id', (clone $ids))
            ->with(['booking:id,number,type,list_at,customer_id', 'booking.customer:id,name', 'supplier:id,name,phone,whatsapp'])
            ->get()
            ->map(fn (BookingItem $i) => self::bookingRow($i->booking, [
                'title' => $i->supplier?->name ?? '—',
                'meta' => 'مورد · '.$i->booking->number,
                'phone' => $i->supplier?->phone ?: $i->supplier?->whatsapp,
            ]));

        $lines = $team->concat($supplier)->sortBy('at')->values();

        return self::card('unconf', $lines->count(), self::list('up', $branch, ['unconf']), $lines->take(self::SHOWN)->all(),
            'كل التعيينات القريبة مؤكدة.');
    }

    /** Card 5: what is still owed on the counted bookings dated within 7 days or in the past (KPI-14). */
    private static function unpaid(CarbonImmutable $now, ?int $branch): array
    {
        $q = self::counted($branch)->where('bookings.remaining_fils', '>', 0)
            ->where('bookings.list_at', '<', $now->startOfDay()->addDays(8));

        $total = (int) (clone $q)->sum('bookings.remaining_fils');

        $rows = (clone $q)->with('customer:id,name')->orderBy('bookings.list_at')->orderBy('bookings.id')
            ->limit(self::SHOWN)->get()
            ->map(fn (Booking $b) => self::bookingRow($b, [
                'money' => Money::format((int) $b->remaining_fils),
                'pay' => route('bkg10', $b),
            ]))->all();

        return self::card('unpaid', (clone $q)->count(), self::list('all', $branch, ['rem']), $rows,
            'لا توجد مبالغ متأخرة.', big: Money::format($total));
    }

    /**
     * Card 6: return tasks not confirmed past their due time, rentals delivered past their return time, and supplier
     * stock past its supplier return time that is not «مُرجَعاً». Only return tasks count, not preparation tasks.
     */
    private static function overdue(CarbonImmutable $now, ?int $branch): array
    {
        $tasks = WarehouseTask::query()
            ->where('type', WarehouseTaskType::Return->value)
            ->whereNotIn('status', [WarehouseTaskStatus::Returned->value, WarehouseTaskStatus::Cancelled->value])
            ->where('due_at', '<', $now)
            ->whereHas('booking', fn (Builder $b) => self::countedFor($b, $branch))
            ->with('booking:id,number,type,list_at,customer_id', 'booking.customer:id,name')
            ->get()
            ->map(fn (WarehouseTask $t) => self::bookingRow($t->booking, [
                'title' => 'مهمة إرجاع',
                'at' => $t->due_at,
                'when' => AmmanTime::dateTime($t->due_at),
            ]));

        $rentals = Booking::query()
            ->where('bookings.type', BookingType::Rental->value)
            ->where('bookings.status', BookingStatus::Delivered->value)
            ->whereNotNull('bookings.return_at')->where('bookings.return_at', '<', $now)
            ->when($branch, fn (Builder $q, int $id) => $q->where('bookings.branch_id', $id))
            ->with('customer:id,name')->get()
            ->map(fn (Booking $b) => self::bookingRow($b, [
                'title' => 'تأجير لم يُرجَع',
                'at' => $b->return_at,
                'when' => AmmanTime::dateTime($b->return_at),
            ]));

        $stock = BookingItem::query()
            ->where('line_type', LineType::ExternalItem->value)
            ->whereNotNull('supplier_return_at')->where('supplier_return_at', '<', $now)
            ->where(fn (Builder $q) => $q->whereNull('supplier_return_status')->orWhere('supplier_return_status', '!=', 'returned'))
            ->whereHas('booking', fn (Builder $b) => self::countedFor($b, $branch))
            ->with(['booking:id,number,type,list_at,customer_id', 'booking.customer:id,name'])
            ->get()
            ->map(fn (BookingItem $i) => self::bookingRow($i->booking, [
                'title' => 'مخزون خارجي: '.$i->name_snapshot,
                'at' => $i->supplier_return_at,
                'when' => AmmanTime::dateTime($i->supplier_return_at),
            ]));

        $count = (clone $tasks)->count() + $rentals->count() + $stock->count();
        $rows = $tasks->concat($rentals)->concat($stock)->sortBy('at')->values()->take(self::SHOWN)->all();

        return self::card('overdue', $count, route('inv06', ['late' => 1]), $rows, 'لا توجد أغراض متأخرة.');
    }

    /** Card 7: made-to-order products whose delivery is due within two days or already past, not yet delivered. */
    private static function madeToOrder(CarbonImmutable $now, ?int $branch): array
    {
        $q = BookingItem::query()
            ->where('line_type', LineType::Product->value)
            ->whereIn('ref_id', Product::query()->where('kind', ProductKind::MadeToOrder->value)->select('id'))
            ->whereNotNull('delivery_due_at')->where('delivery_due_at', '<', $now->startOfDay()->addDays(3))
            ->whereHas('booking', fn (Builder $b) => self::countedFor($b, $branch)
                ->whereNotIn('bookings.status', [BookingStatus::Delivered->value, BookingStatus::Returned->value, BookingStatus::Completed->value]));

        $rows = (clone $q)->with('booking:id,number,type,status,list_at,customer_id', 'booking.customer:id,name')
            ->orderBy('delivery_due_at')->orderBy('id')->limit(self::SHOWN)->get()
            ->map(fn (BookingItem $i) => self::bookingRow($i->booking, [
                'title' => $i->name_snapshot,
                'meta' => $i->booking->status->label().' · '.$i->booking->number,
                'at' => $i->delivery_due_at,
                'when' => AmmanTime::dateTime($i->delivery_due_at),
            ]))->all();

        return self::card('mto', (clone $q)->count(), self::list('all', $branch, [], [BookingType::Sale->value]), $rows,
            'لا توجد منتجات مستحقة.');
    }

    /** Card 8: messages «فشلت» in the last 7 days. A successful resend changes the status, so the row drops out. */
    private static function failed(CarbonImmutable $now, ?int $branch): array
    {
        $q = Message::query()->where('status', Message::FAILED)->where('created_at', '>=', $now->subDays(7))
            ->when($branch, fn (Builder $q, int $id) => $q->whereHas('booking', fn (Builder $b) => $b->where('bookings.branch_id', $id)));

        $rows = (clone $q)->with('booking:id,number,type,list_at')->orderByDesc('created_at')->orderByDesc('id')
            ->limit(self::SHOWN)->get()
            ->map(fn (Message $m) => [
                'title' => $m->phone ?: '—',
                'meta' => $m->template_code,
                'when' => AmmanTime::dateTime($m->created_at),
                'at' => $m->created_at,
                'booking' => $m->booking,
                'phone' => $m->phone,
                'money' => null, 'pay' => null, 'lines' => null, 'red' => false,
            ])->all();

        return self::card('failed', (clone $q)->count(), route('msg01'), $rows, 'لا توجد رسائل فاشلة.');
    }

    /**
     * Card 9: today's money per branch on its box day (KPI-05, KPI-06, KPI-07, KPI-08), without the movements outside
     * the boxes, and each box's status. The big figure is today's net movement (KPI-08).
     */
    private static function money(CarbonImmutable $now, ?int $branch): array
    {
        $day = $now->startOfDay()->toDateString();
        $boxes = array_values(array_map(
            fn (PaymentMethod $m) => $m->value,
            array_filter(PaymentMethod::cases(), fn (PaymentMethod $m) => $m->movesBox()),
        ));

        $branches = Branch::query()->when($branch, fn (Builder $q, int $id) => $q->whereKey($id))
            ->orderBy('sort')->orderBy('id')->get(['id', 'name']);

        $any = false;
        $net = 0;
        $rows = [];
        foreach ($branches as $br) {
            $day_moves = fn () => Transaction::query()->where('branch_id', $br->id)->whereDate('box_date', $day);
            $in_box = fn () => $day_moves()->whereIn('method', $boxes);

            $confirmed = (int) $in_box()->where('direction', TransactionDirection::In->value)
                ->where('status', TransactionStatus::Confirmed->value)->sum('amount_fils');
            $pending = (int) $in_box()->where('direction', TransactionDirection::In->value)
                ->where('status', TransactionStatus::Pending->value)->sum('amount_fils');
            $paid = (int) $in_box()->where('direction', TransactionDirection::Out->value)
                ->where('status', '!=', TransactionStatus::Cancelled->value)->sum('amount_fils');

            $any = $any || $day_moves()->exists();
            $net += $confirmed - $paid;
            $rows[] = [
                'title' => $br->name,
                'meta' => '', 'when' => '', 'at' => null, 'booking' => null, 'phone' => null, 'money' => null, 'pay' => null,
                'red' => false,
                'lines' => [
                    'المقبوض المؤكد' => Money::format($confirmed),
                    'بانتظار التأكيد' => Money::format($pending),
                    'المدفوع' => Money::format($paid),
                    'صافي الحركة' => Money::format($confirmed - $paid),
                    'الصندوق' => CashClosing::isClosed($br->id, $now) ? 'مُسكّر' : 'مفتوح',
                ],
            ];
        }

        return self::card('money', $any ? 1 : 0, route('fin04'), $any ? $rows : [], 'لا حركات اليوم.',
            big: Money::format($net));
    }

    /** Card 10: every revenue entry «بانتظار التأكيد», whatever its day, oldest first (KPI-06 without the day). */
    private static function pending(?int $branch): array
    {
        $q = Transaction::query()->where('direction', TransactionDirection::In->value)
            ->where('status', TransactionStatus::Pending->value)
            ->when($branch, fn (Builder $q, int $id) => $q->where('branch_id', $id));

        $rows = (clone $q)->with(['booking:id,number,type,list_at,customer_id', 'branch:id,name'])
            ->orderBy('tx_at')->orderBy('id')->limit(self::SHOWN)->get()
            ->map(fn (Transaction $t) => [
                'title' => RevenueEntries::kindLabel($t->kind),
                'meta' => ($t->branch?->name ?? '—').($t->booking ? ' · '.$t->booking->number : ''),
                'when' => AmmanTime::dateTime($t->tx_at),
                'at' => $t->tx_at,
                'booking' => $t->booking,
                'phone' => null,
                'money' => Money::format((int) $t->amount_fils),
                'pay' => null, 'lines' => null, 'red' => false,
            ])->all();

        $route = route('fin01', array_filter(['status' => ['pending'], 'branch' => $branch]));

        return self::card('pending', (clone $q)->count(), $route, $rows, 'لا توجد حركات معلّقة.');
    }

    /** Counted bookings, for one branch or all (group ح, FSD §9). */
    private static function counted(?int $branch): Builder
    {
        return BookingAgenda::counted(Booking::query())
            ->when($branch, fn (Builder $q, int $id) => $q->where('bookings.branch_id', $id));
    }

    /** A relation's booking must be counted, in this branch when one is chosen. */
    private static function countedFor(Builder $b, ?int $branch): Builder
    {
        return BookingAgenda::counted($b)->when($branch, fn (Builder $q, int $id) => $q->where('bookings.branch_id', $id));
    }

    /** One booking as a row: the customer, the number and the type, dated by its list date. */
    private static function bookingRow(Booking $b, array $more = []): array
    {
        return array_merge([
            'title' => BookingsPage::customerName($b),
            'meta' => $b->number.' · '.$b->type?->label(),
            'when' => $b->list_at ? AmmanTime::dateTime($b->list_at) : '',
            'at' => $b->list_at,
            'booking' => $b,
            'phone' => null,
            'money' => null,
            'pay' => null,
            'lines' => null,
            'red' => false,
        ], $more);
    }

    /** The card's data: the figure is the count unless a text is given. */
    private static function card(string $key, int $count, string $more, array $rows, string $empty, ?string $big = null, bool $bad = false): array
    {
        return [
            'key' => $key,
            'title' => self::title($key),
            'big' => $big ?? (string) $count,
            'bad' => $bad,
            'count' => $count,
            'rows' => $rows,
            'more' => $count > 0 ? $more : null,
            'empty' => $empty,
        ];
    }

    /** «عرض الكل» of the booking list (BKG-01), with its chip, flags and type, and the branch of the filter. */
    private static function list(string $quick, ?int $branch, array $flags = [], array $types = []): string
    {
        $query = array_filter(['quick' => $quick, 'branch' => $branch]);
        if ($flags) {
            $query['flags'] = $flags;
        }
        if ($types) {
            $query['type'] = $types;
        }

        return route('bkg01', $query);
    }
}
