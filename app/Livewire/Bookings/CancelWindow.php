<?php

namespace App\Livewire\Bookings;

use App\Enums\Role;
use App\Exceptions\VersionConflict;
use App\Livewire\Concerns\WithFormFeedback;
use App\Models\Booking;
use App\Support\BookingBalance;
use App\Support\BookingCancellation;
use App\Support\BookingPostponement;
use App\Support\Money;
use App\Support\SecurityDeposits;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * BKG-14 «إلغاء الحجز» (US-041): a window over BKG-07 («المزيد» #12). «إلغاء الحجز» is disabled until a reason is typed;
 * it asks C-107 in the browser, and the answer calls confirmAnswer(), which cancels through BookingCancellation.
 */
class CancelWindow extends Component
{
    use WithFormFeedback;

    /** The four reason chips of the window (FSD BKG-14, field 1); a chip only fills the field. */
    public const REASONS = ['طلب العميل', 'تغيير الخطة', 'عدم الدفع', 'أخرى'];

    #[Locked]
    public int $bookingId = 0;

    /** The version of the booking when the window opened (E-905 when it changed since). */
    #[Locked]
    public int $version = 0;

    public string $reason = '';

    public function mount(int $bookingId, int $version): void
    {
        $this->bookingId = $bookingId;
        $this->version = $version;
    }

    /** Checked on every request, mount and each call alike (BR-004: the warehouse has no access). */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    /** A reason chip: puts its text in the field, which stays editable. */
    public function pick(string $text): void
    {
        if (in_array($text, self::REASONS, true)) {
            $this->reason = $text;
        }
    }

    /** «إلغاء الحجز» (C-107 first): checks the reason (E-001, E-009), then asks in the browser. */
    public function save(): void
    {
        $this->resetErrorBag();
        $b = $this->booking();
        if ($b === null) {
            return;
        }

        $reason = trim($this->reason);
        if ($reason === '') {
            $this->addError('reason', msg('E-001'));
            $this->dispatch('dania-invalid');

            return;
        }
        if (mb_strlen($reason) > 255) {
            $this->addError('reason', msg('E-009', ['الحد' => 255]));
            $this->dispatch('dania-invalid');

            return;
        }

        $this->dispatch('confirm-cancel', number: (string) $b->number);
    }

    /** C-107 answered «إلغاء الحجز»: cancels the booking and its effects. */
    public function confirmAnswer(): void
    {
        $b = $this->booking();
        if ($b === null) {
            return;
        }

        try {
            $done = BookingCancellation::cancel($b, $this->version, $this->reason, auth()->user());
        } catch (VersionConflict) {
            $this->toast(msg('E-905'), 'e');
            $this->dispatch('cancel-closed');

            return;
        }

        if (! $done) {
            // the status no longer allows it: someone else changed the booking
            $this->toast(msg('E-905'), 'e');
            $this->dispatch('cancel-closed');

            return;
        }

        $this->toast(msg('S-115', ['الرقم' => (string) $b->number]));
        $this->dispatch('cancel-closed');
    }

    public function close(): void
    {
        $this->dispatch('cancel-closed');
    }

    public function render()
    {
        $b = $this->booking();
        $customer = $b?->customer;
        $paid = $b ? BookingBalance::paid($b) : 0;
        $unpaid = $b
            ? (int) $b->payables()->where('status', 'due')->where('paid_fils', 0)->sum('amount_fils')
            : 0;

        return view('livewire.bookings.cancel-window', [
            'booking' => $b,
            'reasons' => self::REASONS,
            'canSubmit' => trim($this->reason) !== '',
            'customerName' => $customer?->name,
            'paidText' => Money::number($paid),
            'unpaidText' => Money::number($unpaid),
            'recipients' => $b ? collect(BookingPostponement::parties($b))->pluck('name')->all() : [],
            // W-103 (US-038): a refundable deposit not returned yet; it never blocks the cancellation
            'securityWarning' => $b ? SecurityDeposits::warning($b) : null,
        ]);
    }

    private function booking(): ?Booking
    {
        return Booking::query()->with('customer')->find($this->bookingId);
    }
}
