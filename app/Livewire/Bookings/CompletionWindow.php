<?php

namespace App\Livewire\Bookings;

use App\Enums\BookingType;
use App\Enums\Role;
use App\Exceptions\VersionConflict;
use App\Livewire\Concerns\WithFormFeedback;
use App\Models\Booking;
use App\Support\BookingCompletion;
use App\Support\Money;
use App\Support\Refusal;
use App\Support\Settings;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * BKG-15 «تأكيد انتهاء الحجز» (US-042): a window over BKG-07 with the checks of the booking. «إنهاء الحجز» is disabled while
 * a blocking check fails; it asks C-108 in the browser, and the answer calls confirmAnswer(), which completes through BookingCompletion.
 */
class CompletionWindow extends Component
{
    use WithFormFeedback;

    #[Locked]
    public int $bookingId = 0;

    /** The version of the booking when the window opened (E-905 when it changed since). */
    #[Locked]
    public int $version = 0;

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

    /** «إنهاء الحجز»: asks C-108 when no blocking check fails; otherwise shows the first failing message. */
    public function save(): void
    {
        $b = $this->booking();
        if ($b === null) {
            return;
        }

        $status = BookingCompletion::status($b);
        if ($status['blocked'] !== null) {
            $this->toast(msg($status['blocked'], BookingCompletion::blockedVars($status['blocked'], $status['remaining'])), 'e');
            $this->dispatch('dania-invalid');

            return;
        }

        $this->dispatch('confirm-complete', number: (string) $b->number, phone: BookingCompletion::reviewPhone($b));
    }

    /** C-108 answered «إنهاء»: completes the booking. */
    public function confirmAnswer(): void
    {
        $b = $this->booking();
        if ($b === null) {
            return;
        }

        try {
            $done = BookingCompletion::complete($b, $this->version, auth()->user());
        } catch (VersionConflict) {
            $this->toast(msg('E-905'), 'e');
            $this->dispatch('complete-closed');

            return;
        } catch (Refusal $e) {
            $this->toast(msg($e->refusal[0], $e->refusal[1] ?? []), 'e');
            $this->dispatch('complete-closed');

            return;
        }

        if (! $done) {
            // the status no longer allows it: someone else changed the booking
            $this->toast(msg('E-905'), 'e');
            $this->dispatch('complete-closed');

            return;
        }

        $this->toast(msg('S-116', ['الرقم' => (string) $b->number]));
        $this->dispatch('complete-closed');
    }

    public function close(): void
    {
        $this->dispatch('complete-closed');
    }

    public function render()
    {
        $b = $this->booking();
        $status = $b ? BookingCompletion::status($b) : null;

        return view('livewire.bookings.completion-window', [
            'booking' => $b,
            'status' => $status,
            'checks' => $b ? $this->checks($b, $status) : [],
            'phone' => $b ? BookingCompletion::reviewPhone($b) : null,
            'autoLink' => Settings::bool('auto_review_link'),
        ]);
    }

    /**
     * The checks of BKG-15 in the prototype's order: the blocking ones, then the returns (W-102) and the security (W-103).
     *
     * @return list<array{key: string, text: string, ok: bool, block: bool, message: string}>
     */
    private function checks(Booking $b, array $status): array
    {
        $checks = [[
            'key' => 'remaining', 'text' => 'المتبقي صفر', 'ok' => $status['remaining'] === 0, 'block' => true,
            'message' => msg('E-107', ['المتبقي' => Money::number($status['remaining'])]),
        ]];
        if ($status['dayRequired']) {
            $checks[] = ['key' => 'day', 'text' => 'اليوم هو تاريخ المناسبة أو بعده', 'ok' => $status['dayOk'], 'block' => true, 'message' => msg('E-108')];
        }
        if ($b->type === BookingType::Sale) {
            $checks[] = ['key' => 'products', 'text' => 'كل المنتجات حسب الطلب «مُسلَّمة»', 'ok' => $status['productsOk'], 'block' => true, 'message' => msg('E-126')];
        }

        $returnable = in_array($b->type, [BookingType::Event, BookingType::Rental], true);
        $late = implode(' ', $status['returns']);
        if ($returnable || $late !== '') {
            $checks[] = ['key' => 'returns', 'text' => 'مهام الإرجاع مؤكدة، والمخزون الخارجي «مُرجَع للمورد»', 'ok' => $late === '', 'block' => false, 'message' => $late];
        }
        if ($returnable || $status['security'] !== null) {
            $checks[] = ['key' => 'security', 'text' => 'التأمين المسترد مردود', 'ok' => $status['security'] === null, 'block' => false, 'message' => (string) $status['security']];
        }

        return $checks;
    }

    private function booking(): ?Booking
    {
        return Booking::query()->with('customer')->find($this->bookingId);
    }
}
