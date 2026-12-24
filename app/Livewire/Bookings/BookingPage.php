<?php

namespace App\Livewire\Bookings;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\ConfirmationStatus;
use App\Enums\CreditDirection;
use App\Enums\LineType;
use App\Enums\Role;
use App\Enums\TransactionStatus;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\CreditEntry;
use App\Models\Media;
use App\Support\AmmanTime;
use App\Support\AuditHistory;
use App\Support\BookingBalance;
use App\Support\BookingProfit;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * BKG-07 · تفاصيل الحجز, first PR of US-048 (review split, US-048a): the header card, the financial strip, the action
 * bar with «المزيد», the tab bar with its rules for the booking type and the role, and the «الملخص» tab.
 * The other tabs are filled by US-048b. SA, AD and EM; never WH (BR-004). A missing or deleted booking shows E-904.
 *
 * Buttons of stories not built yet open their «قيد البناء» route (review change). Actions follow the status table of
 * FSD 6.1.1, as the prototype's BK.can().
 */
class BookingPage extends Component
{
    public const TABS = [
        'summary' => 'الملخص', 'lines' => 'البنود والأسعار', 'team' => 'الفريق', 'payments' => 'الدفعات',
        'security' => 'التأمين والغرامات', 'warehouse' => 'المستودع', 'messages' => 'الرسائل', 'log' => 'السجل',
    ];

    #[Locked]
    public int $bookingId;

    #[Url]
    public string $tab = 'summary';

    /** Every request, Livewire's included: never for WH (BR-004). */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    public function mount(int $booking): void
    {
        $this->bookingId = $booking;
    }

    /**
     * BKG-07 #19: «الفريق» for events, «التأمين والغرامات» for events and rentals, «السجل» for SA and AD (CMP-15).
     *
     * @return array<string, string>
     */
    public static function tabsFor(Booking $b): array
    {
        $type = $b->type;

        return array_filter(self::TABS, fn ($label, $key) => match ($key) {
            'team' => $type === BookingType::Event,
            'security' => in_array($type, [BookingType::Event, BookingType::Rental], true),
            'log' => Gate::allows(AuditHistory::GATE),
            default => true,
        }, ARRAY_FILTER_USE_BOTH);
    }

    public function show(string $tab): void
    {
        $this->tab = $tab;
    }

    /** FSD 6.1.1: what the booking's status allows (the prototype's BK.can). */
    public static function can(Booking $b, string $action): bool
    {
        $s = $b->status;
        $t = $b->type;
        $eventOrRental = in_array($t, [BookingType::Event, BookingType::Rental], true);

        return match ($action) {
            'edit' => in_array($s->value, BookingsPage::EDITABLE, true),
            'payments' => $s !== BookingStatus::Cancelled && BookingBalance::remaining($b) > 0,
            'postpone' => $eventOrRental && in_array($s, [BookingStatus::Confirmed, BookingStatus::Postponed], true),
            'cancel' => in_array($s, [BookingStatus::Confirmed, BookingStatus::Postponed], true),
            'complete' => ($s === BookingStatus::Confirmed && $t !== BookingType::Rental) || ($s === BookingStatus::Returned && $t === BookingType::Rental),
            'deliver' => $t === BookingType::Rental && $s === BookingStatus::Confirmed,
            'collect' => $t === BookingType::Rental && $s === BookingStatus::Delivered,
            'transfer' => ! in_array($s, [BookingStatus::Completed, BookingStatus::Cancelled], true),
            'delete' => $s === BookingStatus::Draft,
            default => false,
        };
    }

    /** «تأكيد الانتهاء» takes the place of «تسجيل دفعة» when nothing is left and the day has come (prototype). */
    public static function showsComplete(Booking $b): bool
    {
        if (! self::can($b, 'complete') || BookingBalance::remaining($b) > 0) {
            return false;
        }
        $day = $b->starts_at ?? $b->event_date;

        return in_array($b->type, [BookingType::Rental, BookingType::Sale], true)
            || ($day && $day->copy()->startOfDay()->lte(now(AmmanTime::ZONE)->startOfDay()));
    }

    /**
     * «المزيد» (BKG-07 #10): the actions #11 to #18 the status allows, in the prototype's order.
     *
     * @return list<array{key: string, label: string, icon: string, url: string, danger?: bool}>
     */
    public static function moreItems(Booking $b): array
    {
        $items = [];
        if (self::can($b, 'postpone')) {
            $items[] = ['key' => 'postpone', 'label' => $b->status === BookingStatus::Postponed ? 'تحديد الموعد' : 'تأجيل', 'icon' => 'clock', 'url' => route('bkg13', $b->id)];
        }
        if (self::can($b, 'cancel')) {
            $items[] = ['key' => 'cancel', 'label' => 'إلغاء الحجز', 'icon' => 'close', 'url' => route('bkg14', $b->id), 'danger' => true];
        }
        if (self::can($b, 'complete')) {
            $items[] = ['key' => 'complete', 'label' => 'تأكيد الانتهاء', 'icon' => 'check', 'url' => route('bkg15', $b->id)];
        }
        if (self::can($b, 'deliver')) {
            $items[] = ['key' => 'deliver', 'label' => 'تسليم الأغراض', 'icon' => 'truck', 'url' => route('bkg.deliver', $b->id)];
        }
        if (self::can($b, 'collect')) {
            $items[] = ['key' => 'collect', 'label' => 'استلام الأغراض من العميل', 'icon' => 'box', 'url' => route('bkg.collect', $b->id)];
        }
        if ($b->type === BookingType::Event) {
            $items[] = ['key' => 'contract', 'label' => 'طباعة العقد', 'icon' => 'print', 'url' => route('doc01', $b->id)];
        }
        $items[] = ['key' => 'copy', 'label' => 'نسخ الحجز', 'icon' => 'copy', 'url' => route('bkg17', $b->id)];
        if (self::can($b, 'transfer')) {
            $items[] = ['key' => 'transfer', 'label' => 'نقل المتابعة', 'icon' => 'people', 'url' => route('bkg16', $b->id)];
        }
        if (self::can($b, 'delete')) {
            $items[] = ['key' => 'delete', 'label' => 'حذف المسودة', 'icon' => 'trash', 'url' => route('bkg.delete', $b->id), 'danger' => true];
        }

        return $items;
    }

    /** «أُكّد»: the first audit line that set the status to «مؤكد» (on creation, or a later change). */
    private static function confirmedAt(Booking $b): ?\DateTimeInterface
    {
        $label = __('statuses.booking.confirmed');

        return AuditLog::query()->where('entity_type', $b->getMorphClass())->where('entity_id', $b->id)->orderBy('id')->get(['changes', 'created_at'])
            ->first(fn (AuditLog $l) => collect($l->changes)->contains(fn ($r) => ($r['field'] ?? null) === 'الحالة' && ($r['to'] ?? null) === $label))
            ?->created_at;
    }

    public function render()
    {
        $b = Booking::query()
            ->with(['customer', 'branch:id,name', 'eventType:id,name', 'responsible:id,name', 'creator:id,name', 'canceller:id,name', 'contractElements.element'])
            ->withCount([
                'assignments',
                'assignments as unconfirmed_team_count' => fn ($q) => $q->where('confirmation_status', ConfirmationStatus::Unconfirmed->value),
                'items as unconfirmed_supplier_count' => fn ($q) => $q->where('line_type', LineType::ExternalItem->value)->whereNull('supplier_confirmed_at'),
            ])
            ->find($this->bookingId);

        if (! $b) {
            return view('livewire.bookings.booking-page', ['b' => null])->layout('components.layouts.app', ['title' => 'تفاصيل الحجز', 'screen' => 'BKG-07']);
        }

        $tabs = self::tabsFor($b);
        if (! array_key_exists($this->tab, $tabs)) {
            $this->tab = 'summary';
        }

        $data = [
            'b' => $b,
            'tabs' => $tabs,
            'due' => BookingBalance::due($b),
            'paid' => BookingBalance::paid($b),
            'remaining' => BookingBalance::remaining($b),
        ];

        if ($this->tab === 'summary') {
            $data += [
                'profit' => BookingProfit::of($b),
                'suggested' => (int) $b->items()->whereNull('parent_line_id')->sum('total_fils'),
                'photos' => Media::query()->of($b, Booking::PHOTOS)->orderBy('id')->get(),
                'confirmedAt' => self::confirmedAt($b),
                // W-105 (A-41): a confirmed booking with no active payment
                'noActivePayment' => $b->status === BookingStatus::Confirmed && ! $b->payments()
                    ->whereHas('transaction', fn ($t) => $t->where('status', '!=', TransactionStatus::Cancelled->value))->exists(),
                // the cancelled banner: what moved to the customer's credit (US-041 writes it)
                'creditMoved' => $b->status === BookingStatus::Cancelled
                    ? (int) CreditEntry::query()->where('booking_id', $b->id)->where('direction', CreditDirection::In->value)->sum('amount_fils') : 0,
            ];
        }

        return view('livewire.bookings.booking-page', $data)->layout('components.layouts.app', ['title' => $b->number, 'screen' => 'BKG-07']);
    }
}
