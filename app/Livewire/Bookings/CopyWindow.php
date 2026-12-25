<?php

namespace App\Livewire\Bookings;

use App\Enums\BookingType;
use App\Enums\Role;
use App\Livewire\Concerns\WithFormFeedback;
use App\Models\Booking;
use App\Models\EventType;
use App\Support\AmmanTime;
use App\Support\BookingCopy;
use App\Support\Refusal;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

/**
 * BKG-17 «نسخ الحجز» (US-044-a, BR-03A): copies an event or a rental to a new date. It is a page of its own, opened from
 * the «نسخ» item of BKG-07 (#16) and of the BKG-01 row menu (#15). A henna or a sale opens its create form pre-filled
 * instead (BookingCopy). On «نسخ» the new draft is saved and opens in its form (event at step 4, rental in its form).
 */
class CopyWindow extends Component
{
    use WithFormFeedback;

    #[Locked]
    public int $bookingId = 0;

    /** The new day: the event day, or the new pickup day of a rental (field 1). */
    public string $new_date = '';

    /** Field 2 (events only); the source's times when empty. */
    public string $start = '';

    public string $end = '';

    /** Field 3 (events only). */
    public string $event_type_id = '';

    /** Fields 4–6 (events only for the team and the elements). */
    public bool $copy_lines = true;

    public bool $copy_team = true;

    public bool $copy_elements = true;

    public function mount(Booking $booking)
    {
        $this->bookingId = $booking->id;

        // a henna or a sale: its create form, pre-filled, saves nothing until «حفظ»
        if ($booking->type === BookingType::Henna) {
            return $this->redirect(route('bkg04.new', ['copy' => $booking->id]), navigate: false);
        }
        if ($booking->type === BookingType::Sale) {
            return $this->redirect(route('bkg06.new', ['copy' => $booking->id]), navigate: false);
        }

        $day = $booking->type === BookingType::Event ? $booking->event_date : $booking->delivery_at;
        $this->new_date = $day ? AmmanTime::date($day->copy()->addDay()) : '';
        $this->start = $booking->starts_at ? AmmanTime::time($booking->starts_at->format('H:i')) : '';
        $this->end = $booking->ends_at ? AmmanTime::time($booking->ends_at->format('H:i')) : '';
        $this->event_type_id = (string) ($booking->event_type_id ?? '');

        return null;
    }

    /** Checked on every request, mount and each call alike (BR-004: the warehouse has no access to bookings). */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    /** «نسخ» (#1): checks the fields (E-001, E-005, E-006, E-007), makes the draft and opens it (S-118). */
    public function save()
    {
        $b = $this->booking();
        if ($b === null) {
            $this->toast(msg('E-904'), 'e', true);

            return null;
        }
        $isEvent = $b->type === BookingType::Event;

        $this->trimInputs();
        $this->resetErrorBag();
        $rules = ['new_date' => ['required']];
        $messages = ['new_date.required' => msg('E-001')];
        if ($isEvent) {
            $rules['event_type_id'] = ['required'];
            $messages['event_type_id.required'] = msg('E-001');
        }
        $this->validateForm($rules, $messages);

        $date = AmmanTime::parseDate($this->new_date);
        if ($date === null) {
            $this->addError('new_date', msg('E-005'));
        }
        $start = $end = null;
        if ($isEvent) {
            $start = $this->start === '' ? null : AmmanTime::parseTime($this->start);
            $end = $this->end === '' ? null : AmmanTime::parseTime($this->end);
            if ($this->start !== '' && $start === null) {
                $this->addError('start', msg('E-006'));
            }
            if ($this->end !== '' && $end === null) {
                $this->addError('end', msg('E-006'));
            }
        }
        if ($this->getErrorBag()->isNotEmpty()) {
            $this->dispatch('dania-invalid');

            return null;
        }

        try {
            $copy = BookingCopy::create($b, [
                'new_date' => CarbonImmutable::instance($date),
                'start' => $start,
                'end' => $end,
                'event_type_id' => $isEvent ? (int) $this->event_type_id : null,
                'lines' => $this->copy_lines,
                'team' => $isEvent && $this->copy_team,
                'elements' => $isEvent && $this->copy_elements,
            ], auth()->user());
        } catch (Refusal $e) {
            $this->dispatch('dania-invalid');
            if ($e->refusal[0] === 'E-007') {
                $this->addError('end', msg('E-007'));

                return null;
            }
            $this->toast(msg($e->refusal[0], $e->refusal[1]), 'e', true);

            return null;
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return null;
        }

        $this->formSaved();
        session()->flash('toast', ['text' => msg('S-118', ['الرقم' => $copy->number]), 'kind' => 's']);

        return $this->redirect($isEvent
            ? route('bkg03', ['booking' => $copy->id, 'step' => 4])
            : route('bkg05', $copy->id), navigate: false);
    }

    /** «إلغاء» and «×»: back to the source booking. */
    public function cancel()
    {
        $b = $this->booking();

        return $b ? $this->redirectRoute('bkg07', $b, navigate: false) : $this->redirectRoute('bkg01', navigate: false);
    }

    public function render()
    {
        $b = $this->booking();

        return view('livewire.bookings.copy-window', [
            'booking' => $b,
            'isEvent' => $b?->type === BookingType::Event,
            'eventTypes' => EventType::choices($b?->event_type_id),
        ])->layout('components.layouts.app', ['title' => 'نسخ الحجز', 'screen' => 'BKG-17']);
    }

    private function trimInputs(): void
    {
        foreach (['new_date', 'start', 'end'] as $f) {
            $this->{$f} = trim($this->{$f});
        }
    }

    private function booking(): ?Booking
    {
        return Booking::query()->find($this->bookingId);
    }
}
