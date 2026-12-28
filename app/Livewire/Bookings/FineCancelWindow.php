<?php

namespace App\Livewire\Bookings;

use App\Enums\Role;
use App\Livewire\Concerns\WithFormFeedback;
use App\Models\BookingFine;
use App\Support\BookingFines;
use App\Support\Money;
use App\Support\Refusal;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

/**
 * BKG-07 #41 «إلغاء الغرامة» (US-039, C-111): a reason is required; the answer («إلغاء الغرامة») calls confirmAnswer(), which cancels
 * through BookingFines (E-121 when the fine was collected and its entry is confirmed; A-50).
 */
class FineCancelWindow extends Component
{
    use WithFormFeedback;

    #[Locked]
    public int $fineId = 0;

    public string $reason = '';

    public function mount(int $fineId): void
    {
        $this->fineId = $fineId;
    }

    /** Checked on every request, mount and each call alike (BR-004). */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    /** Checks the reason (E-001, E-009), then asks C-111 in the browser. */
    public function ask(): void
    {
        $this->reason = trim($this->reason);
        $this->resetErrorBag();
        $this->validateForm(['reason' => ['required', 'string', 'max:255']], [
            'reason.required' => msg('E-001'), 'reason.max' => msg('E-009', ['الحد' => 255]),
        ]);
        $fine = $this->fine();
        if ($fine === null) {
            $this->toast(msg('E-904'), 'e', true);

            return;
        }
        $this->dispatch('confirm-fine-cancel', type: $fine->violationType?->name ?? '', amount: Money::number((int) $fine->amount_fils));
    }

    /** After C-111. */
    public function confirmAnswer(): void
    {
        $fine = $this->fine();
        if ($fine === null) {
            $this->toast(msg('E-904'), 'e', true);

            return;
        }

        try {
            DB::transaction(fn () => BookingFines::cancel($fine, $this->reason, auth()->user()));
        } catch (Refusal $e) {
            $this->dispatch('dania-invalid');
            $this->toast(msg($e->refusal[0], $e->refusal[1]), 'e', true);

            return;
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }

        $this->formSaved();
        $this->toast(msg('S-113'));
        $this->dispatch('fine-closed', saved: true);
    }

    public function close(): void
    {
        $this->dispatch('fine-closed', saved: false);
    }

    public function render()
    {
        return view('livewire.bookings.fine-cancel-window', ['fine' => $this->fine()]);
    }

    private function fine(): ?BookingFine
    {
        return BookingFine::query()->with('violationType')->find($this->fineId);
    }
}
