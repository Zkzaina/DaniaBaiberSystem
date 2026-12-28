<?php

namespace App\Livewire\Bookings;

use App\Enums\Role;
use App\Exceptions\VersionConflict;
use App\Livewire\Concerns\WithFormFeedback;
use App\Models\Booking;
use App\Support\BookingDeletion;
use App\Support\Refusal;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

/**
 * BKG-07 #18 «حذف المسودة» (US-044-b): opened by the «المزيد» item. C-002 asks in the browser on opening; the answer
 * («حذف») calls confirmAnswer(), which moves the draft to the recycle bin (S-002) and takes the user to BKG-01. «تراجع» goes back
 * to the booking.
 */
class DeleteDraftWindow extends Component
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

    /** Checked on every request, mount and each call alike (BR-004: the warehouse has no access to bookings). */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    /** Opens C-002 in the browser; the page's Alpine code listens for the event. */
    public function ask(): void
    {
        $b = $this->booking();
        if ($b) {
            $this->dispatch('confirm-draft-delete', name: $b->number);
        }
    }

    /** After C-002 («حذف»): moves the draft to the bin, then BKG-01 with S-002. */
    public function confirmAnswer()
    {
        $b = $this->booking();
        if ($b === null) {
            $this->toast(msg('E-904'), 'e', true);

            return null;
        }

        try {
            BookingDeletion::delete($b, $this->version, auth()->user());
        } catch (VersionConflict $e) {
            $this->dispatch('dania-invalid');
            $this->toast(msg('E-905'), 'e', true);

            return null;
        } catch (Refusal $e) {
            $this->dispatch('dania-invalid');
            $this->toast(msg($e->refusal[0], $e->refusal[1]), 'e', true);

            return null;
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return null;
        }

        $this->formSaved();
        session()->flash('toast', ['text' => msg('S-002'), 'kind' => 's']);

        return $this->redirectRoute('bkg01', navigate: false);
    }

    /** «تراجع» after C-002: back to the booking. */
    public function close()
    {
        $b = $this->booking();

        return $b ? $this->redirectRoute('bkg07', $b, navigate: false) : $this->redirectRoute('bkg01', navigate: false);
    }

    public function render()
    {
        return view('livewire.bookings.delete-draft-window');
    }

    private function booking(): ?Booking
    {
        return Booking::query()->find($this->bookingId);
    }
}
