<?php

namespace App\Livewire\Bookings;

use App\Enums\Role;
use App\Exceptions\VersionConflict;
use App\Livewire\Concerns\WithFormFeedback;
use App\Models\Booking;
use App\Models\User;
use App\Support\BookingFollowUp;
use App\Support\Refusal;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * BKG-16 «نقل المتابعة» (US-043): a window over BKG-07 («المزيد» #17). Picks the new follower (AD or EM, active, not the
 * current one) and an optional note. «نقل» asks C-112 in the browser, and the answer calls confirmAnswer(), which goes through
 * BookingFollowUp::transfer().
 */
class FollowUpWindow extends Component
{
    use WithFormFeedback;

    #[Locked]
    public int $bookingId = 0;

    /** The version of the booking when the window opened (E-905 when it changed since). */
    #[Locked]
    public int $version = 0;

    public string $new_responsible_id = '';

    public string $note = '';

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

    /** «نقل» (C-112 first): checks the new follower (E-001) and the note (E-009), then asks in the browser. */
    public function save(): void
    {
        $this->resetErrorBag();
        $b = $this->booking();
        if ($b === null) {
            return;
        }

        if (trim($this->new_responsible_id) === '') {
            $this->addError('new_responsible_id', msg('E-001'));
            $this->dispatch('dania-invalid');

            return;
        }
        $to = BookingFollowUp::candidates($b)->firstWhere('id', (int) $this->new_responsible_id);
        if ($to === null) {
            $this->toast(msg('E-904'), 'e');

            return;
        }
        if (mb_strlen(trim($this->note)) > 255) {
            $this->addError('note', msg('E-009', ['الحد' => 255]));
            $this->dispatch('dania-invalid');

            return;
        }

        $this->dispatch('confirm-followup', number: (string) $b->number, name: $to->name);
    }

    /** C-112 answered «نقل»: moves the follow-up, then S-117. */
    public function confirmAnswer(): void
    {
        $b = $this->booking();
        if ($b === null) {
            return;
        }

        try {
            BookingFollowUp::transfer($b, (int) $this->new_responsible_id, trim($this->note), auth()->user(), $this->version);
        } catch (VersionConflict) {
            $this->toast(msg('E-905'), 'e');
            $this->dispatch('followup-closed');

            return;
        } catch (Refusal $e) {
            $this->toast(msg($e->refusal[0], $e->refusal[1]), 'e');
            $this->dispatch('followup-closed');

            return;
        }

        $name = User::query()->whereKey((int) $this->new_responsible_id)->value('name');
        $this->toast(msg('S-117', ['الاسم' => (string) $name]));
        $this->dispatch('followup-closed');
    }

    public function close(): void
    {
        $this->dispatch('followup-closed');
    }

    public function render()
    {
        $b = Booking::query()->with(['responsible:id,name', 'creator:id,name'])->find($this->bookingId);

        return view('livewire.bookings.follow-up-window', [
            'booking' => $b,
            'candidates' => $b ? BookingFollowUp::candidates($b) : collect(),
            'canSubmit' => trim($this->new_responsible_id) !== '',
        ]);
    }

    private function booking(): ?Booking
    {
        $b = Booking::query()->find($this->bookingId);
        if ($b === null) {
            $this->toast(msg('E-904'), 'e');
            $this->dispatch('followup-closed');
        }

        return $b;
    }
}
