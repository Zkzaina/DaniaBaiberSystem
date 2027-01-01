<?php

namespace App\Livewire\Bookings;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\ConfirmationStatus;
use App\Enums\CreditDirection;
use App\Enums\FineStatus;
use App\Enums\LineType;
use App\Enums\PayableType;
use App\Enums\PaymentMethod;
use App\Enums\PersonType;
use App\Enums\ProductStatus;
use App\Enums\Role;
use App\Enums\SecurityType;
use App\Enums\TransactionStatus;
use App\Enums\TransportType;
use App\Livewire\Concerns\TracksSupplierItems;
use App\Livewire\Concerns\WithFormFeedback;
use App\Messaging\Messenger;
use App\Messaging\WhatsAppSendFailed;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\BookingFine;
use App\Models\BookingItem;
use App\Models\BookingOrganization;
use App\Models\BookingSecurity;
use App\Models\CreditEntry;
use App\Models\Customer;
use App\Models\Freelancer;
use App\Models\Media;
use App\Models\Message;
use App\Models\Supplier;
use App\Models\User;
use App\Support\AmmanTime;
use App\Support\Audit;
use App\Support\AuditHistory;
use App\Support\BookingBalance;
use App\Support\BookingDeletion;
use App\Support\BookingProfit;
use App\Support\BookingTeam;
use App\Support\BookingTransport;
use App\Support\Refusal;
use App\Support\Reviews;
use App\Support\SecurityDeposits;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * BKG-07 · تفاصيل الحجز (US-048): the header card, the financial strip, the action bar with «المزيد», the tab bar
 * with its rules for the booking type and the role (US-048a), and the eight tabs (US-048b). Only the open tab's data
 * is read (NFR-01). SA, AD and EM; never WH (BR-004). A missing or deleted booking shows E-904.
 *
 * BKG-10 «تسجيل دفعة» opens as a window over the page (PaymentForm embedded); route bkg10 opens the page with the
 * window already open. Buttons of stories not built yet open their «قيد البناء» route (review change). Actions follow
 * the status table of FSD 6.1.1, as the prototype's BK.can().
 *
 * «نسخ رابط التقييم» in the action bar is not in the prototype (Zeina, 31-12-2026): the staff send the customer's review
 * link themselves when no WhatsApp message carried it (Reviews::linkFor).
 */
class BookingPage extends Component
{
    use TracksSupplierItems, WithFormFeedback;

    public const TABS = [
        'summary' => 'الملخص', 'lines' => 'البنود والأسعار', 'team' => 'الفريق', 'payments' => 'الدفعات',
        'security' => 'التأمين والغرامات', 'warehouse' => 'المستودع', 'messages' => 'الرسائل', 'log' => 'السجل',
    ];

    /** «البنود والأسعار»: the line groups of BKG-03 field 13, in the prototype's order per booking type (BK.GROUPS, BK.KIND). */
    public const LINE_GROUPS = [
        'package' => 'الباقة', 'service' => 'الخدمات', 'kosha' => 'الكوشة', 'inventory_item' => 'أغراض المخزون',
        'external_item' => 'المخزون الخارجي', 'product' => 'المنتجات', 'other_request' => 'طلبات أخرى',
    ];

    public const GROUPS_BY_TYPE = [
        'event' => ['package', 'service', 'kosha', 'inventory_item', 'external_item', 'product', 'other_request'],
        'rental' => ['inventory_item', 'external_item', 'other_request'],
        'sale' => ['product', 'other_request'],
        'henna' => [],
    ];

    /** booking_items.supplier_return_status of an external stock line (BR-068; BKG-08 in US-034-c). */
    public const EXTERNAL_STATUS = ['ordered' => 'مطلوب', 'received' => 'مستلم من المورد', 'returned' => 'مُرجَع للمورد'];

    /** messages.status as the tabs show it: [label, badge class]. «logged» is the log driver (nothing sent). */
    public const MESSAGE_STATUS = [
        Message::LOGGED => ['أُرسلت', 'st-ok'],
        Message::SENT => ['أُرسلت', 'st-ok'],
        Message::QUEUED => ['قيد الإرسال', 'st-pending'],
        'failed' => ['فشلت', 'st-void'],
        Message::NO_NUMBER => ['لم تُرسل — لا يوجد رقم', 'st-draft'],
    ];

    public const RECIPIENT_TYPES = ['customer' => 'عميل', 'freelancer' => 'فري لانسر', 'user' => 'مستخدمة', 'supplier' => 'مورد'];

    /** warehouse_tasks.status badge classes (prototype IX.stCls). */
    public const TASK_BADGE = ['new' => 'st-confirmed', 'ready' => 'st-ok', 'awaiting' => 'st-pending', 'returned' => 'st-ok', 'suspended' => 'st-pending', 'cancelled' => 'st-void'];

    #[Locked]
    public int $bookingId;

    #[Url]
    public string $tab = 'summary';

    /** BKG-10 open as a window over the page. */
    #[Locked]
    public bool $paying = false;

    /** BKG-09 open as a window («تعيين شخص», «تعديل» on a team row) and the assignment it edits (null for a new one). */
    #[Locked]
    public bool $assigning = false;

    #[Locked]
    public ?int $assignmentId = null;

    /** US-037-c: «لون اللباس للمجموعة» (#33) window is open. */
    public bool $colouring = false;

    /** US-037-c: «تعديل المواصلات» (#34) window is open. */
    public bool $transporting = false;

    /** US-040: «تأجيل» / «تحديد الموعد» (BKG-13) window is open, over the page (route bkg13). */
    public bool $postponing = false;

    /** US-041: «إلغاء الحجز» (BKG-14) window is open, over the page (route bkg14). */
    public bool $cancelling = false;

    /** The BKG-11 window's mode (add, edit or refund), or null while it is closed (US-038). */
    public ?string $securityMode = null;

    /** BKG-12 «إضافة غرامة» window is open (US-039). */
    public bool $fining = false;

    /** BKG-07 #18 «حذف المسودة» window (C-002) is open (US-044-b). */
    public bool $deleting = false;

    /** The fine whose «إلغاء الغرامة» window (C-111) is open, or null (US-039). */
    public ?int $cancellingFine = null;

    /** BKG-16 «نقل المتابعة» (US-043), a window over the page. */
    public bool $transferring = false;

    /** US-042: «تأكيد انتهاء الحجز» (BKG-15) window is open, over the page (route bkg15). */
    public bool $completing = false;

    /** US-046: «تسليم الأغراض» (BKG-07 #14) or «استلام الأغراض من العميل» (#15) window is open, over the page (routes bkg.deliver, bkg.collect). */
    public bool $handover = false;

    #[Locked]
    public string $handoverMode = 'deliver';

    /** US-037-c: a freelancer chosen as driver who is not in the team yet: BKG-09 opens with the role «سائق». */
    #[Locked]
    public ?string $driverKey = null;

    /** Every request, Livewire's included: never for WH (BR-004). */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    /** $pay comes from route bkg10, $assign from route bkg09: the page with the window open. */
    public function mount(int $booking, bool $pay = false, bool $assign = false, bool $postpone = false, bool $cancel = false, bool $transfer = false, bool $complete = false, ?string $handover = null): void
    {
        $this->bookingId = $booking;
        if ($pay && ($b = Booking::find($booking)) && PaymentForm::canPay($b)) {
            $this->paying = true;
        }
        if ($assign) {
            $this->assign();
        }
        if ($postpone && ($b = Booking::find($booking)) && self::can($b, 'postpone')) {
            $this->postponing = true;
        }
        if ($cancel && ($b = Booking::find($booking)) && self::can($b, 'cancel')) {
            $this->cancelling = true;
        }
        if ($complete && ($b = Booking::find($booking)) && self::can($b, 'complete')) {
            $this->completing = true;
        }
        // the route name says which step, as for bkg11 and bkg12: route defaults are given to mount() by position
        $handover ??= request()->routeIs('bkg.deliver') ? 'deliver' : (request()->routeIs('bkg.collect') ? 'collect' : null);
        if ($handover && ($b = Booking::find($booking)) && in_array($handover, ['deliver', 'collect'], true) && self::can($b, $handover)) {
            $this->handover = true;
            $this->handoverMode = $handover;
        }
        if ($transfer && ($b = Booking::find($booking)) && self::can($b, 'transfer')) {
            $this->transferring = true;
        }
        // BKG-11 (US-038) opens the window over the page: the route name says so (no extra mount argument, see bkg16)
        // BKG-07 #18 «حذف المسودة» (US-044-b): the window opens over the page when the status allows it
        if (request()->routeIs('bkg.delete') && ($b = Booking::find($booking)) && self::can($b, 'delete')) {
            $this->deleting = true;
        }
        if (request()->routeIs('bkg11')) {
            $this->openSecurity('add');
        }
        if (request()->routeIs('bkg12')) {
            $this->openFine();
        }
    }

    #[On('handover-closed')]
    public function closeHandover(): void
    {
        $this->handover = false;
    }

    /** US-040: «تأجيل» or «تحديد الموعد» in «المزيد» (BKG-07 #11) opens BKG-13 over the page; only when the status allows it. */
    public function openPostpone(): void
    {
        $b = Booking::find($this->bookingId);
        if ($b && self::can($b, 'postpone')) {
            $this->postponing = true;
        }
    }

    #[On('postpone-closed')]
    public function closePostpone(): void
    {
        $this->postponing = false;
    }

    #[On('cancel-closed')]
    public function closeCancel(): void
    {
        $this->cancelling = false;
    }

    #[On('security-closed')]
    public function closeSecurity(): void
    {
        $this->securityMode = null;
    }

    /** BKG-07 «+ غرامة» (#40, US-039): opens BKG-12 when the status allows it (6.1.1). */
    public function openFine(): void
    {
        $b = Booking::find($this->bookingId);
        if ($b && self::can($b, 'fine')) {
            $this->fining = true;
        }
    }

    /** BKG-07 «إلغاء الغرامة» (#41, US-039): opens the cancel window for one fine. */
    public function openFineCancel(int $fine): void
    {
        $f = BookingFine::query()->where('booking_id', $this->bookingId)->find($fine);
        if ($f && $f->status === FineStatus::Active) {
            $this->cancellingFine = $f->id;
        }
    }

    #[On('fine-closed')]
    public function closeFine(): void
    {
        $this->fining = false;
        $this->cancellingFine = null;
    }

    /** BKG-07 #37–#39 (US-038): opens BKG-11. Add and edit are decided by whether a deposit is recorded; refund needs something left to return. */
    public function openSecurity(string $mode): void
    {
        $b = Booking::find($this->bookingId);
        if (! $b || ! in_array($mode, ['add', 'edit', 'refund'], true)) {
            return;
        }
        $deposit = SecurityDeposits::current($b);
        if ($mode === 'refund') {
            $allowed = self::can($b, 'security_refund') && $deposit && SecurityDeposits::available($deposit) > 0;
        } else {
            $mode = $deposit?->transaction_id ? 'edit' : 'add';
            $allowed = self::can($b, 'security');
        }
        if ($allowed) {
            $this->securityMode = $mode;
        }
    }

    #[On('followup-closed')]
    public function closeTransfer(): void
    {
        $this->transferring = false;
    }

    #[On('complete-closed')]
    public function closeComplete(): void
    {
        $this->completing = false;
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

    /** «تسجيل دفعة» (BKG-07 #7): BKG-10 as a window over the page. */
    public function pay(): void
    {
        $b = Booking::find($this->bookingId);
        if ($b && PaymentForm::canPay($b)) {
            $this->paying = true;
        }
    }

    /** «تعيين شخص» (BKG-07 #27) or «تعديل» on a team row (#28): BKG-09 as a window over the page. */
    public function assign(?int $id = null): void
    {
        $b = Booking::find($this->bookingId);
        if ($b && self::can($b, 'team')) {
            $this->assignmentId = $id;
            $this->driverKey = null;
            $this->assigning = true;
        }
    }

    /** BKG-09 closed after it saved, or with «إلغاء»: the page reads the team again. */
    #[On('team-closed')]
    public function closeAssign(): void
    {
        $this->assigning = false;
        $this->assignmentId = null;
        $this->driverKey = null;
    }

    /** «تعديل المواصلات» (BKG-07 #34): a window over the page; only for a team that is not completed or cancelled. */
    public function openTransport(): void
    {
        $b = Booking::find($this->bookingId);
        if ($b && self::can($b, 'team')) {
            $this->transporting = true;
        }
    }

    #[On('transport-closed')]
    public function closeTransport(): void
    {
        $this->transporting = false;
    }

    /** The transport window picked a freelancer driver with no assignment yet: BKG-09 opens with the role «سائق». */
    #[On('open-driver-assign')]
    public function openDriverAssign(string $key): void
    {
        $this->transporting = false;
        $b = Booking::find($this->bookingId);
        if (! $b || ! self::can($b, 'team')) {
            return;
        }
        $this->assignmentId = null;
        $this->driverKey = $key;
        $this->assigning = true;
    }

    /** «لون اللباس للمجموعة» (BKG-07 #33): needs two assignments or more (review change). */
    public function openColour(): void
    {
        $b = Booking::find($this->bookingId);
        if ($b && self::can($b, 'team') && $b->assignments()->count() >= 2) {
            $this->colouring = true;
        }
    }

    #[On('group-colour-closed')]
    public function closeColour(): void
    {
        $this->colouring = false;
    }

    /** The window checked its fields: the members get the colour at once, with no message (BR-047). */
    #[On('group-colour-applied')]
    public function applyColour(array $ids, int $colorId): void
    {
        $b = Booking::find($this->bookingId);
        $this->colouring = false;
        if (! $b || ! self::can($b, 'team')) {
            $this->toast(msg('E-118'), 'e');

            return;
        }
        try {
            $this->changeTeam(fn () => BookingTeam::setGroupColour($b, $ids, $colorId, auth()->user()), 'S-001');
        } catch (ValidationException) {
            $this->toast(msg('E-001'), 'e');
        }
    }

    /**
     * «تغيير الحالة» (BKG-07 #24, S-122): a made-to-order product of a sale moves to its next state only (WF-64). The change
     * is audited (NFR-11); the warehouse has no access (boot()).
     */
    public function advanceProduct(int $lineId): void
    {
        $b = Booking::find($this->bookingId);
        $line = $b?->items()->whereKey($lineId)->first();
        if (! $b || ! $line || ! self::canAdvanceProduct($b, $line)) {
            $this->toast(msg('E-904'), 'e');

            return;
        }

        $from = ProductStatus::tryFrom((string) $line->product_status);
        $to = $from->next();
        $line->forceFill(['product_status' => $to->value])->save();
        Audit::log('product_status', $line, [Audit::row('حالة المنتج', $from->label(), $to->label())]);
        $this->toast(msg('S-122', ['الحالة' => $to->label()]));
    }

    /** BKG-07 #24 rule: a made-to-order product line of a confirmed booking (a sale or an event, prototype) that still has a next state. */
    public static function canAdvanceProduct(Booking $b, BookingItem $l): bool
    {
        if (in_array($b->status, [BookingStatus::Draft, BookingStatus::Cancelled], true) || $l->line_type !== LineType::Product) {
            return false;
        }

        return ProductStatus::tryFrom((string) $l->product_status)?->next() !== null;
    }

    /** «تحديث الحالة» of a supplier item (BKG-07 #25, US-028): S-001. #26 is confirmSupplier(); both are in TracksSupplierItems. */
    protected function supplierItemMoved(): string
    {
        return 'S-001';
    }

    /** A change of the team with its message, or E-118 when the booking was cancelled or completed at the same moment. */
    private function changeTeam(\Closure $change, string $done): void
    {
        try {
            $change();
            $this->toast(msg($done));
        } catch (Refusal $e) {
            $this->toast(msg($e->refusal[0]), 'e');
        }
    }

    /** «تأشير كمؤكد» (BKG-07 #30) on a team row: S-119. */
    public function confirmAssignment(int $id): void
    {
        $b = Booking::find($this->bookingId);
        $a = BookingAssignment::query()->where('booking_id', $this->bookingId)->find($id);
        if ($b && $a && self::can($b, 'team')) {
            $this->changeTeam(fn () => BookingTeam::confirm($b, $a, auth()->user()), 'S-119');
        } elseif ($b && $a) {
            $this->toast(msg('E-118'), 'e');
        }
    }

    /**
     * «إعادة الإرسال» (BKG-07 #31) on a failed message, from a team row or the messages tab: S-124 when it goes out,
     * E-122 when the provider refuses it. Only a failed message with a number can be sent again.
     */
    public function resendMessage(int $id): void
    {
        $b = Booking::find($this->bookingId);
        $m = Message::query()->where('booking_id', $this->bookingId)->find($id);
        if (! $b || ! $m || ! self::can($b, 'team') || $m->status !== Message::FAILED || ! $m->phone) {
            return;
        }

        try {
            app(Messenger::class)->resend($m);
            $this->toast(msg('S-124'));
        } catch (Refusal $e) {
            $this->toast(msg($e->refusal[0]), 'e');
        } catch (WhatsAppSendFailed) {
            $this->toast(msg('E-122'), 'e');
        }
    }

    /** «إلغاء التعيين» (#29) on a team row, after C-105. */
    public function removeRow(int $id): void
    {
        $b = Booking::find($this->bookingId);
        $a = BookingAssignment::query()->where('booking_id', $this->bookingId)->find($id);
        if ($b && $a && self::can($b, 'team')) {
            $this->changeTeam(fn () => BookingTeam::remove($b, $a, auth()->user()), 'S-108');
        } elseif ($b && $a) {
            $this->toast(msg('E-118'), 'e');
        }
    }

    /** The window closed («إغلاق», «إلغاء» or Escape): the page reads the booking again, so the strip and the tabs follow a new payment. */
    #[On('payment-closed')]
    public function closePayment(): void
    {
        $this->paying = false;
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
            'delete' => BookingDeletion::canDelete($b),   // a draft with no payment (US-044-b)
            // the tabs (US-048b): team changes, a security deposit (US-038) and a fine (US-039)
            'team' => ! in_array($s, [BookingStatus::Completed, BookingStatus::Cancelled], true),
            'security' => $eventOrRental && ! in_array($s, [BookingStatus::Draft, BookingStatus::Completed, BookingStatus::Cancelled], true),
            'fine' => $eventOrRental && ! in_array($s, [BookingStatus::Draft, BookingStatus::Cancelled], true),
            // a refund is allowed on completed and cancelled bookings too (FSD 6.1.1, US-038)
            'security_refund' => $eventOrRental && $s !== BookingStatus::Draft,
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

    /* ---------- the tabs (US-048b) ---------- */

    /**
     * «البنود والأسعار»: the top lines in their groups (BKG-03 field 13), each package with its lines «ضمن الباقة»,
     * then the external payments (payables of type external_payment, US-034-d) with their FIN-02 status.
     *
     * @return array{groups: list<array{key: string, label: string, lines: Collection<int, BookingItem>}>, children: Collection, externalPayments: Collection}
     */
    public static function linesData(Booking $b): array
    {
        $lines = $b->items()->with('supplier:id,name')->orderBy('sort_order')->orderBy('id')->get();
        $top = $lines->whereNull('parent_line_id');
        $keys = self::GROUPS_BY_TYPE[$b->type->value] ?? [];
        // a line of a kind outside the type's groups is still shown, after them: nothing is ever hidden
        foreach ($top as $l) {
            if (! in_array($l->line_type->value, $keys, true)) {
                $keys[] = $l->line_type->value;
            }
        }
        $groups = [];
        foreach ($keys as $key) {
            $of = $top->filter(fn (BookingItem $l) => $l->line_type->value === $key)->values();
            if ($of->isNotEmpty()) {
                $groups[] = ['key' => $key, 'label' => self::LINE_GROUPS[$key] ?? $key, 'lines' => $of];
            }
        }

        return [
            'groups' => $groups,
            'children' => $lines->whereNotNull('parent_line_id')->groupBy('parent_line_id'),
            'externalPayments' => $b->payables()->where('type', PayableType::ExternalPayment->value)->orderBy('id')->get(),
            'plannedPayments' => $b->externalPayments()->whereNull('payable_id')->orderBy('sort_order')->orderBy('id')->get(),   // a draft's: no payable yet
        ];
    }

    /**
     * «الفريق»: the assignments with their person, role, colour, message state and confirmation (BR-055), and the
     * suppliers of the external stock lines with their confirmation.
     *
     * @return array{team: Collection<int, BookingAssignment>, unconfirmed: int, messageOf: array<int, ?Message>, suppliers: Collection<int, BookingItem>}
     */
    public static function teamData(Booking $b): array
    {
        $team = $b->assignments()->with(['freelancer:id,name,whatsapp', 'user:id,name,phone', 'role:id,name', 'costumeColor:id,name,color', 'confirmer:id,name'])
            ->orderBy('group_no')->orderBy('id')->get();
        // the last message of the booking to each person: N-02 (freelancer) or N-27 (user); none yet in a draft
        $messages = Message::query()->where('booking_id', $b->id)
            ->whereIn('recipient_type', [PersonType::Freelancer->value, PersonType::User->value])
            ->orderBy('id')->get()->keyBy(fn (Message $m) => $m->recipient_type.':'.$m->recipient_id);
        $messageOf = [];
        foreach ($team as $a) {
            $messageOf[$a->id] = $messages->get($a->person_type->value.':'.($a->person_type === PersonType::Freelancer ? $a->freelancer_id : $a->user_id));
        }

        return [
            'team' => $team,
            'transport' => BookingTransport::text($b->transport_type ?? TransportType::None, BookingTransport::driverOf($b)),
            'unconfirmed' => $team->where('confirmation_status', ConfirmationStatus::Unconfirmed)->count(),
            'messageOf' => $messageOf,
            'suppliers' => $b->items()->with('supplier:id,name')->where('line_type', LineType::ExternalItem->value)->orderBy('id')->get(),
        ];
    }

    /** The team as the colour window lists it: [id, name, role] (US-037-c). */
    public static function colourMembers(Booking $b): array
    {
        return $b->assignments()->with(['freelancer:id,name', 'user:id,name', 'role:id,name'])
            ->orderBy('group_no')->orderBy('id')->get()
            ->map(fn (BookingAssignment $a) => ['id' => $a->id, 'name' => (string) ($a->person_type === PersonType::Freelancer ? $a->freelancer?->name : $a->user?->name), 'role' => (string) $a->role?->name])
            ->values()->all();
    }

    /** The team row's message state (prototype MSGST): «لم تُرسل بعد» with no message. */
    public static function messageState(?Message $m): array
    {
        return $m ? (self::MESSAGE_STATUS[$m->status] ?? [$m->status, 'st-draft']) : ['لم تُرسل بعد', 'st-draft'];
    }

    /**
     * «الدفعات» (BR-086): every payment in time order with the remaining after it (cancelled ones struck through and
     * skipped in the running total), then the credit uses and the loyalty-point uses (amount and method only, BR-195).
     *
     * @return array{payments: Collection, remainingAfter: array<int, int>, creditUses: Collection, pointUses: Collection}
     */
    public static function paymentsData(Booking $b, int $due): array
    {
        $payments = $b->payments()->with(['branch:id,name', 'receiver:id,name', 'transaction'])->orderBy('paid_at')->orderBy('id')->get();
        $run = 0;
        $after = [];
        foreach ($payments as $p) {
            if ($p->transaction?->status !== TransactionStatus::Cancelled) {
                $run += $p->amount_fils;
            }
            $after[$p->id] = max(0, $due - $run + BookingBalance::moved($b->id, $p));
        }

        return [
            'payments' => $payments,
            'remainingAfter' => $after,
            'creditUses' => CreditEntry::query()->where('booking_id', $b->id)
                ->where(fn ($q) => $q->where('direction', CreditDirection::Out->value)->orWhere('is_difference', true))->orderBy('id')->get(),
            'pointUses' => $payments->filter(fn ($p) => $p->method === PaymentMethod::LoyaltyPoints && $p->transaction?->status !== TransactionStatus::Cancelled)->values(),
        ];
    }

    /** «المستودع» (FSD 6.7): the prep and return tasks of the booking with their items; read only. */
    public static function warehouseData(Booking $b): Collection
    {
        return $b->warehouseTasks()->with(['items.item', 'confirmer:id,name', 'photos'])->orderBy('due_at')->orderBy('id')->get();
    }

    /**
     * «الرسائل» (FSD 6.11): the booking's messages, newest first, with the recipient's name.
     *
     * @return array{messages: Collection<int, Message>, names: array<string, string>}
     */
    public static function messagesData(Booking $b): array
    {
        $messages = Message::query()->where('booking_id', $b->id)->orderByDesc('id')->get();
        $names = [];
        $byType = $messages->whereNotNull('recipient_id')->groupBy('recipient_type');
        foreach ($byType as $type => $of) {
            $ids = $of->pluck('recipient_id')->unique()->all();
            $found = match ($type) {
                'customer' => Customer::withTrashed()->whereKey($ids)->get()->mapWithKeys(fn (Customer $c) => [$c->id => $c->displayName()]),
                'freelancer' => Freelancer::withTrashed()->whereKey($ids)->pluck('name', 'id'),
                'user' => User::query()->whereKey($ids)->pluck('name', 'id'),
                'supplier' => Supplier::withTrashed()->whereKey($ids)->pluck('name', 'id'),
                default => collect(),
            };
            foreach ($found as $id => $name) {
                $names[$type.':'.$id] = $name;
            }
        }

        return ['messages' => $messages, 'names' => $names];
    }

    /** BKG-07 «التأمين» tab (US-038): the live deposit, what is left to return (A-54) and the buttons' rules. */
    public static function securityData(Booking $b): array
    {
        $deposit = SecurityDeposits::current($b);
        $left = $deposit ? SecurityDeposits::available($deposit) : 0;

        return [
            'deposit' => $deposit,
            'left' => $left,
            'depositEntry' => $deposit?->transaction()->with('branch:id,name')->first(),
            'deducted' => $deposit ? SecurityDeposits::deducted($deposit) : 0,
            'canRecord' => self::can($b, 'security') && ! $deposit?->transaction_id,
            'canEdit' => self::can($b, 'security') && (bool) $deposit?->transaction_id,
            'canRefund' => self::can($b, 'security_refund') && $left > 0,
            'fines' => BookingFine::query()->with(['violationType', 'payment.transaction', 'creator:id,name'])->where('booking_id', $b->id)->orderBy('id')->get(),
        ];
    }

    /** The state of a deposit as the tabs show it (prototype BK.SEC). */
    public static function depositState(BookingSecurity $s): string
    {
        return match (true) {
            ! $s->transaction_id => 'غير مسجّل بعد (مع المسودة)',
            $s->refunded_at !== null => 'مُسترد',
            $s->type === SecurityType::NonRefundable => 'غير مسترد',
            default => 'محتفظ به',
        };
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
            // «نسخ رابط التقييم» in the action bar: the customer's review link while there is no review yet
            'reviewLink' => Reviews::linkFor($b),
        ];

        // the colour window's members: the team, as the window lists them (US-037-c)
        $data['colourMembers'] = $this->colouring ? self::colourMembers($b) : [];

        // only the open tab's data is read (NFR-01)
        $data += match ($this->tab) {
            'summary' => [
                'profit' => BookingProfit::of($b),
                'transport' => BookingTransport::text($b->transport_type ?? TransportType::None, BookingTransport::driverOf($b)),
                'suggested' => (int) $b->items()->sum('total_fils'),
                'deposit' => SecurityDeposits::current($b),
                'org' => $b->type === BookingType::Event ? BookingOrganization::query()->with('values.category')->where('booking_id', $b->id)->first() : null,
                'photos' => Media::query()->of($b, Booking::PHOTOS)->orderBy('id')->get(),
                'confirmedAt' => self::confirmedAt($b),
                // W-105 (A-41): a confirmed booking with no active payment
                'noActivePayment' => $b->status === BookingStatus::Confirmed && ! $b->payments()
                    ->whereHas('transaction', fn ($t) => $t->where('status', '!=', TransactionStatus::Cancelled->value))->exists(),
                // the cancelled banner: what moved to the customer's credit (US-041 writes it)
                'creditMoved' => $b->status === BookingStatus::Cancelled
                    ? (int) CreditEntry::query()->where('booking_id', $b->id)->where('direction', CreditDirection::In->value)
                        ->where('is_difference', false)->whereNull('payment_id')->sum('amount_fils') : 0,
            ],
            'lines' => self::linesData($b) + [
                'profit' => BookingProfit::of($b),
                'suggested' => (int) $b->items()->sum('total_fils'),
            ],
            'team' => self::teamData($b),
            'payments' => self::paymentsData($b, $data['due']),
            'warehouse' => ['tasks' => self::warehouseData($b)],
            'messages' => self::messagesData($b),
            'security' => self::securityData($b),
            default => [],
        };

        return view('livewire.bookings.booking-page', $data)->layout('components.layouts.app', ['title' => $b->number, 'screen' => 'BKG-07']);
    }
}
