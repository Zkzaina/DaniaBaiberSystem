<?php

namespace App\Livewire\Bookings;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\Role;
use App\Exceptions\VersionConflict;
use App\Livewire\Concerns\WithFormFeedback;
use App\Models\Booking;
use App\Support\AmmanTime;
use App\Support\BookingPostponement;
use App\Support\Refusal;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * BKG-13 «تأجيل الحجز» / «تحديد الموعد» (US-040): a window over BKG-07. «تأجيل» checks the fields, then asks C-106 in the
 * browser; the answer calls confirmAnswer(), which saves through BookingPostponement. A rental has a pickup and a return.
 */
class PostponeWindow extends Component
{
    use WithFormFeedback;

    #[Locked]
    public int $bookingId = 0;

    /** The version of the booking when the window opened (E-905 when it changed since). */
    #[Locked]
    public int $version = 0;

    /** «new» (a new date) or «none» (no date for now; a confirmed booking only). */
    public string $mode = 'new';

    /** The event day, or a rental's pickup day. */
    public string $date = '';

    public string $start = '';

    /** An event's end time. */
    public string $end = '';

    /** A rental's return day and time. */
    public string $returnDate = '';

    public string $returnTime = '';

    public string $reason = '';

    public function mount(int $bookingId, int $version): void
    {
        $this->bookingId = $bookingId;
        $this->version = $version;

        $b = $this->booking();
        $current = $b ? BookingPostponement::current($b) : null;
        if ($current) {
            [$start, $end] = $current;
            $this->date = $start->format('d/m/Y');
            $this->start = AmmanTime::time($start->format('H:i'));
            if ($b->type === BookingType::Rental) {
                $this->returnDate = $end->format('d/m/Y');
                $this->returnTime = AmmanTime::time($end->format('H:i'));
            } else {
                $this->end = AmmanTime::time($end->format('H:i'));
            }
        }
    }

    /** Checked on every request, mount and each call alike (BR-004: the warehouse has no access). */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    /** «تأجيل» or «تحديد الموعد»: checks the fields, then asks C-106 (the browser answers with confirmAnswer()). */
    public function save(): void
    {
        $this->resetErrorBag();
        $b = $this->booking();
        if ($b === null || ! BookingPage::can($b, 'postpone')) {
            return;
        }

        if (mb_strlen($this->reason) > 255) {
            $this->addError('reason', msg('E-009', ['الحد' => 255]));
            $this->dispatch('dania-invalid');

            return;
        }

        $when = null;
        if ($this->mode === 'none') {
            if ($b->status !== BookingStatus::Confirmed) {
                return;
            }
        } else {
            $when = $this->newTime($b);
            if ($when === false) {
                $this->dispatch('dania-invalid');

                return;
            }
            // E-119 before the question: the new time is the current one (BKG-13 field 2)
            $current = BookingPostponement::current($b);
            if ($b->status === BookingStatus::Confirmed && $current && $current[0]->equalTo($when['start']) && $current[1]->equalTo($when['end'])) {
                $this->addError('date', msg('E-119'));
                $this->dispatch('dania-invalid');

                return;
            }
        }

        $this->dispatch('confirm-postpone', text: $when ? AmmanTime::dateTime($when['start']) : 'بدون موعد');
    }

    /** C-106 answered «تأكيد»: saves the postponement. */
    public function confirmAnswer(): void
    {
        $this->resetErrorBag();
        $b = $this->booking();
        if ($b === null) {
            return;
        }

        $when = null;
        if ($this->mode === 'new') {
            $when = $this->newTime($b);
            if ($when === false) {
                return;
            }
        }

        try {
            BookingPostponement::postpone($b, $this->version, $when, $this->reason, auth()->user());
        } catch (Refusal $e) {
            $this->addError($e->refusal[0] === 'E-119' ? 'date' : 'returnDate', msg($e->refusal[0]));
            $this->dispatch('dania-invalid');

            return;
        } catch (VersionConflict) {
            $this->toast(msg('E-905'), 'e');
            $this->dispatch('postpone-closed');

            return;
        }

        $this->toast(msg('S-114'));
        $this->dispatch('postpone-closed');
    }

    public function close(): void
    {
        $this->dispatch('postpone-closed');
    }

    /**
     * The new time from the fields (E-001, E-005, E-006, E-007, E-106 under the field), or false.
     *
     * @return array{start: CarbonImmutable, end: CarbonImmutable}|false
     */
    private function newTime(Booking $b): array|false
    {
        $ok = true;
        $rental = $b->type === BookingType::Rental;

        $this->checkField('date', $this->date, AmmanTime::parseDate($this->date), 'E-005', $ok);
        $this->checkField('start', $this->start, AmmanTime::parseTime($this->start), 'E-006', $ok);
        if ($rental) {
            $this->checkField('returnDate', $this->returnDate, AmmanTime::parseDate($this->returnDate), 'E-005', $ok);
            $this->checkField('returnTime', $this->returnTime, AmmanTime::parseTime($this->returnTime), 'E-006', $ok);
        } else {
            $this->checkField('end', $this->end, AmmanTime::parseTime($this->end), 'E-006', $ok);
        }
        if (! $ok) {
            return false;
        }

        if ($rental) {
            $start = AmmanTime::parseMoment($this->date, $this->start);
            $end = AmmanTime::parseMoment($this->returnDate, $this->returnTime);
            if ($end->lessThanOrEqualTo($start)) {
                $this->addError('returnDate', msg('E-106'));

                return false;
            }

            return ['start' => $start, 'end' => $end];
        }

        $startHhmm = AmmanTime::parseTime($this->start);
        $endHhmm = AmmanTime::parseTime($this->end);
        if ($error = AmmanTime::checkEnd($startHhmm, $endHhmm)) {
            $this->addError('end', msg($error));

            return false;
        }

        return ['start' => AmmanTime::parseMoment($this->date, $this->start), 'end' => AmmanTime::parseMoment($this->date, $this->end)];
    }

    /** E-001 when the field is empty, the given code when it is not a valid value. */
    private function checkField(string $field, string $value, mixed $parsed, string $code, bool &$ok): void
    {
        if (trim($value) === '') {
            $this->addError($field, msg('E-001'));
            $ok = false;
        } elseif ($parsed === null) {
            $this->addError($field, msg($code));
            $ok = false;
        }
    }

    private function booking(): ?Booking
    {
        return Booking::query()->find($this->bookingId);
    }

    public function render()
    {
        $b = $this->booking();
        $warnings = [];
        if ($b && $this->mode === 'new') {
            $start = AmmanTime::parseMoment($this->date, $this->start);
            $end = $b->type === BookingType::Rental
                ? AmmanTime::parseMoment($this->returnDate, $this->returnTime)
                : AmmanTime::parseMoment($this->date, $this->end);
            if ($start && $end && $end->greaterThan($start)) {
                $warnings = BookingPostponement::conflicts($b, $start, $end);
            }
        }

        return view('livewire.bookings.postpone-window', [
            'confirmed' => $b?->status === BookingStatus::Confirmed,
            'rental' => $b?->type === BookingType::Rental,
            'recipients' => $b ? array_column(BookingPostponement::parties($b), 'name') : [],
            'warnings' => $warnings,
        ]);
    }
}
