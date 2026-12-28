<?php

namespace App\Livewire\Bookings;

use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Exceptions\VersionConflict;
use App\Livewire\Concerns\WithFormFeedback;
use App\Models\Booking;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * BKG-07 #14 «تسليم الأغراض» and #15 «استلام الأغراض من العميل» (US-046): a window over the booking page. The answer to
 * C-115 (deliver) or C-116 (collect) calls confirmAnswer(): the status becomes «مُسلَّم» or «مُرجَع», and the save is audited with
 * the user and the time (the «الحالة» row of the booking's log).
 */
class HandoverWindow extends Component
{
    use WithFormFeedback;

    #[Locked]
    public int $bookingId = 0;

    /** The version of the booking when the window opened (E-905 when it changed since). */
    #[Locked]
    public int $version = 0;

    /** deliver: a confirmed rental goes out; collect: a delivered rental comes back. */
    #[Locked]
    public string $mode = 'deliver';

    public function mount(int $bookingId, int $version, string $mode): void
    {
        $this->bookingId = $bookingId;
        $this->version = $version;
        $this->mode = in_array($mode, ['deliver', 'collect'], true) ? $mode : 'deliver';
    }

    /** Checked on every request, mount and each call alike (BR-004: the warehouse has no access). */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    /** Asks C-115 or C-116 in the browser, when the booking still allows the step. */
    public function save(): void
    {
        $b = $this->booking();
        if ($b === null) {
            return;
        }
        if (! $this->allowed($b)) {
            $this->toast(msg('E-905'), 'e');
            $this->dispatch('handover-closed');

            return;
        }

        $this->dispatch('confirm-handover', mode: $this->mode, number: (string) $b->number);
    }

    /** C-115 or C-116 answered «تسليم» or «استلام»: the status changes, guarded by the version the window opened with. */
    public function confirmAnswer(): void
    {
        $b = $this->booking();
        if ($b === null) {
            return;
        }

        try {
            if (! $this->allowed($b)) {
                throw new VersionConflict;
            }
            $b->status = $this->mode === 'deliver' ? BookingStatus::Delivered : BookingStatus::Returned;
            $b->forceFill($this->mode === 'deliver'
                ? ['delivered_at' => now(), 'delivered_by' => auth()->id()]
                : ['collected_at' => now(), 'collected_by' => auth()->id()]);
            $b->saveAtVersion($this->version);   // E-905 when someone saved in between
        } catch (VersionConflict) {
            $this->toast(msg('E-905'), 'e', true);
            $this->dispatch('handover-closed');

            return;
        }

        $this->toast(msg($this->mode === 'deliver' ? 'S-120' : 'S-121'));
        $this->dispatch('handover-closed');
    }

    public function close(): void
    {
        $this->dispatch('handover-closed');
    }

    public function render()
    {
        return view('livewire.bookings.handover-window', [
            'booking' => $this->booking(),
        ]);
    }

    private function booking(): ?Booking
    {
        return Booking::query()->find($this->bookingId);
    }

    /** The one rule of the step: BookingPage::can() (a rental, confirmed for deliver, delivered for collect). */
    private function allowed(Booking $b): bool
    {
        return BookingPage::can($b, $this->mode) && $b->version === $this->version;
    }
}
