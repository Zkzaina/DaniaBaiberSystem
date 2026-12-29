<?php

namespace App\Livewire\Finance;

use App\Livewire\Concerns\WithFormFeedback;
use App\Models\Booking;
use App\Models\Branch;
use App\Support\AmmanTime;
use App\Support\Money;
use App\Support\Once;
use App\Support\StandaloneEntries;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Livewire\Component;

/**
 * FIN-03 «حركة مستقلة» (US-067): a standalone income or expense, opened from FIN-01 «+ إيراد مستقل» (?dir=in) and
 * FIN-02 «+ مصروف مستقل» (?dir=out). SA, AD and EM (route middleware); the warehouse keeper is refused.
 * Saving goes to App\Support\StandaloneEntries; «إلغاء» and «×» go back to the screen that opened it.
 */
class StandaloneEntryForm extends Component
{
    use WithFormFeedback;

    public string $direction = 'out';

    public string $description = '';

    public string $amount = '';

    public ?int $bookingId = null;

    public string $bookingSearch = '';

    /** «paid» (مدفوع الآن) or «due» (مستحق); an expense only. */
    public string $status = 'paid';

    public string $dueDate = '';

    public string $method = 'cash';

    public string $branch = '';

    public string $date = '';

    public string $time = '';

    public string $note = '';

    public function mount(): void
    {
        $this->direction = request('dir') === 'in' ? 'in' : 'out';

        $now = CarbonImmutable::now(AmmanTime::ZONE);
        $this->date = AmmanTime::date($now);
        $this->time = AmmanTime::time($now->format('H:i'));
        $this->dueDate = AmmanTime::date($now);
        $this->branch = (string) (auth()->user()->branch_id ?? Branch::query()->orderBy('sort')->value('id') ?? '');
    }

    public function isIncome(): bool
    {
        return $this->direction === 'in';
    }

    /** Whether the entry is paid on the day (an income always is, as a pending entry on its box). */
    public function paidNow(): bool
    {
        return $this->isIncome() || $this->status === 'paid';
    }

    /** The bookings matching what is typed (number or customer name), for the «الحجز المرتبط» field. */
    public function bookingMatches(): Collection
    {
        $q = trim($this->bookingSearch);
        if ($q === '' || $this->bookingId !== null) {
            return collect();
        }

        return Booking::query()->with('customer:id,name')
            ->where(fn ($w) => $w->where('number', 'like', '%'.$q.'%')
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', '%'.$q.'%')))
            ->orderByDesc('id')->limit(8)->get(['id', 'number', 'customer_id', 'status']);
    }

    public function pickBooking(int $id): void
    {
        if (Booking::query()->whereKey($id)->exists()) {
            $this->bookingId = $id;
            $this->bookingSearch = '';
        }
    }

    public function clearBooking(): void
    {
        $this->bookingId = null;
    }

    public function selectedBooking(): ?Booking
    {
        return $this->bookingId ? Booking::query()->with('customer:id,name')->find($this->bookingId) : null;
    }

    /** The box choices: the active branches, in «الترتيب» order. */
    public function branches(): Collection
    {
        return Branch::query()->orderBy('sort')->orderBy('id')->get(['id', 'name']);
    }

    /** The URL of the screen that opened this window (FIN-01 for an income, FIN-02 for an expense). */
    public function backUrl(): string
    {
        return route($this->isIncome() ? 'fin01' : 'fin02');
    }

    public function save(): void
    {
        $this->resetErrorBag();

        $description = trim($this->description);
        if ($description === '') {
            $this->addError('description', msg('E-001'));
        } elseif (mb_strlen($description) > 255) {
            $this->addError('description', msg('E-009', ['الحد' => 255]));
        }

        $amount = Money::parse($this->amount);
        if ($amount === null || $amount <= 0) {
            $this->addError('amount', msg('E-003'));
        }

        $due = null;
        if (! $this->isIncome() && $this->status === 'due') {
            if (trim($this->dueDate) === '') {
                $this->addError('dueDate', msg('E-001'));
            } else {
                $due = AmmanTime::parseDate($this->dueDate);
                if ($due === null) {
                    $this->addError('dueDate', msg('E-005'));
                }
            }
        }

        $at = null;
        if ($this->paidNow()) {
            if (! in_array($this->method, array_map(fn ($m) => $m->value, StandaloneEntries::METHODS), true)) {
                $this->addError('method', msg('E-001'));
            }
            if ($this->branch === '') {
                $this->addError('branch', msg('E-001'));
            }
            if (trim($this->date) === '') {
                $this->addError('date', msg('E-001'));
            } elseif (AmmanTime::parseDate($this->date) === null) {
                $this->addError('date', msg('E-005'));
            }
            if (trim($this->time) === '') {
                $this->addError('time', msg('E-001'));
            } elseif (AmmanTime::parseTime($this->time) === null) {
                $this->addError('time', msg('E-006'));
            }
            $at = AmmanTime::parseMoment($this->date, $this->time);
            if ($at !== null && $at->greaterThan(CarbonImmutable::now(AmmanTime::ZONE))) {
                $this->addError('date', msg('E-116'));
                $at = null;
            }
        }

        $note = trim($this->note);
        if (mb_strlen($note) > 255) {
            $this->addError('note', msg('E-009', ['الحد' => 255]));
        } elseif (mb_strlen(StandaloneEntries::text($description, $note)) > 255) {
            $this->addError('note', msg('E-009', ['الحد' => 255]));
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        // FSD §7.4: the same entry sent again within 10 seconds is refused
        if (! Once::claim('standalone', [$this->direction, $description, (string) $amount, (string) $this->bookingId, $this->status, $note, $this->method, $this->branch, $this->date, $this->time, $this->dueDate])) {
            return;
        }

        $refused = StandaloneEntries::save([
            'direction' => $this->direction,
            'description' => $description,
            'amount' => $amount,
            'booking_id' => $this->bookingId,
            'status' => $this->status,
            'due_date' => $due,
            'method' => $this->paidNow() ? $this->method : null,
            'branch' => $this->paidNow() ? (int) $this->branch : null,
            'at' => $at,
            'note' => $note,
        ], auth()->user());

        if ($refused) {
            $this->refuse($refused);

            return;
        }

        session()->flash('toast', ['text' => msg('S-406'), 'kind' => 's']);
        $this->redirect($this->backUrl(), navigate: false);
    }

    /** Shows a refusal on the field it belongs to, or as a message. */
    private function refuse(array $refused): void
    {
        [$code, $vars] = $refused;
        $field = match ($code) {
            'E-401', 'E-001' => 'branch',
            'E-116' => 'date',
            'E-904' => 'bookingId',
            default => null,
        };

        $field
            ? $this->addError($field, msg($code, $vars))
            : $this->toast(msg($code, $vars), 'e', true);
    }

    public function render()
    {
        return view('livewire.finance.standalone-entry')
            ->layout('components.layouts.app', ['title' => 'حركة مستقلة', 'screen' => 'FIN-03']);
    }
}
