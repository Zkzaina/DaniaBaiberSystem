<?php

namespace App\Livewire\Bookings;

use App\Enums\PersonType;
use App\Enums\Role;
use App\Enums\TransportType;
use App\Livewire\Concerns\WithFormFeedback;
use App\Models\Booking;
use App\Support\BookingTransport;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * BKG-07 #34 «تعديل المواصلات» (US-037-c): the transport of the booking, as a window over the page. A driver who is a
 * freelancer and has no assignment yet opens BKG-09 with the role «سائق» (the page does that); the rest saves at once.
 */
class TransportWindow extends Component
{
    use WithFormFeedback;

    #[Locked]
    public int $bookingId = 0;

    public string $type = TransportType::None->value;

    /** The chosen driver's key «freelancer:12» or «user:5», or ''. */
    public string $driver = '';

    public function mount(int $bookingId): void
    {
        $this->bookingId = $bookingId;
        $b = Booking::query()->findOrFail($bookingId);
        $this->type = ($b->transport_type ?? TransportType::None)->value;
        $driver = BookingTransport::driverOf($b);
        $this->driver = $driver ? BookingTransport::keyOf($driver) : '';
    }

    /** Checked on every request, mount and each call alike (BR-004: the warehouse has no access). */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    public function save(): void
    {
        $this->resetErrorBag();
        $b = Booking::query()->findOrFail($this->bookingId);
        if (! BookingPage::can($b, 'team')) {
            $this->toast(msg('E-118'), 'e');
            $this->dispatch('transport-closed');

            return;
        }
        $type = TransportType::from($this->type);
        $parsed = BookingTransport::parseKey($this->driver);

        if ($type === TransportType::Driver) {
            if ($parsed === null) {
                $this->addError('driver', msg('E-001'));
                $this->dispatch('dania-invalid');

                return;
            }
            if ($parsed['kind'] === PersonType::Freelancer->value && ! $this->hasDriverAssignment($b)) {
                $this->dispatch('open-driver-assign', key: $this->driver);

                return;
            }
        }

        try {
            BookingTransport::set($b, $type, $type === TransportType::Driver ? $this->driver : null, auth()->user());
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }
            $this->dispatch('dania-invalid');

            return;
        }

        $this->toast(msg('S-001'));
        $this->dispatch('transport-closed');
    }

    public function close(): void
    {
        $this->dispatch('transport-closed');
    }

    /** The chosen freelancer already has a driver assignment on this booking. */
    private function hasDriverAssignment(Booking $b): bool
    {
        return $b->assignments()->with('role:id,name')->get()
            ->contains(fn ($a) => BookingTransport::isDriverRole($a->role?->name) && BookingTransport::keyOf($a) === $this->driver);
    }

    public function render()
    {
        return view('livewire.bookings.transport-window', [
            'options' => BookingTransport::options(),
            'types' => TransportType::cases(),
        ]);
    }
}
