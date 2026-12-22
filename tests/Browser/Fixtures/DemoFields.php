<?php

namespace Tests\Browser\Fixtures;

use App\Livewire\Concerns\WithFormFeedback;
use App\Rules\Amount;
use App\Rules\DateField;
use App\Rules\PhoneNumber;
use App\Rules\TimeField;
use App\Support\AmmanTime;
use App\Support\Money;
use App\Support\Phone;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/** A form used only by the EN-01b browser tests: the amount, phone, date and time fields end to end. */
class DemoFields extends Component
{
    use WithFormFeedback;

    public string $payment = '';

    public string $price = '';

    public string $phone = '';

    public string $event_date = '';

    public string $start = '';

    public string $end = '';

    public bool $ends_next_day = false;

    /** What the server would store, shown on the page for the tests. */
    public array $stored = [];

    public function save(): void
    {
        $this->validateForm([
            'payment' => ['required', Amount::positive()],
            'price' => ['required', Amount::zeroOrMore()],
            'phone' => ['required', new PhoneNumber],
            'event_date' => ['required', new DateField],
            'start' => ['required', new TimeField],
            'end' => ['required', new TimeField],
        ], [
            'required' => msg('E-001'),
        ]);

        $start = AmmanTime::parseTime($this->start);
        $end = AmmanTime::parseTime($this->end);

        if ($code = AmmanTime::checkEnd($start, $end, $this->ends_next_day)) {
            $this->dispatch('dania-invalid');
            throw ValidationException::withMessages(['end' => msg($code)]);
        }

        $this->stored = [
            'payment_fils' => Money::parse($this->payment),
            'price_fils' => Money::parse($this->price),
            'phone' => Phone::parse($this->phone),
            'event_date' => AmmanTime::parseDate($this->event_date)->toDateString(),
            'start' => $start,
            'end' => $end,
        ];

        $this->toast(msg('S-001'));
        $this->formSaved();
    }

    public function render()
    {
        return view('fixtures::demo-fields');
    }
}
