{{-- Time field (FSD CMP-09): 12-hour time (ص/م), a list in 15-minute steps, or typed directly
     («7:30 م», «7 م», «19:30»). Wrong time: E-006.
     Usage: <x-time name="start" label="وقت البداية" required wire:model="start" />
     On the server: validate with new TimeField, read AmmanTime::parseTime($this->start) («19:30»).
     Start and end: when the end is not after the start, Dania.askNextDay(endInput) asks C-004 in the browser;
     keep the answer with `$wire.ends_next_day = yes` (no extra request), and on saving AmmanTime::checkEnd() → E-007. --}}
@props(['name', 'label', 'required' => false])
<x-field :name="$name" :label="$label" :required="$required">
    <input id="{{ $name }}" {{ $attributes->merge(['class' => 'in']) }} list="{{ $name }}-list" autocomplete="off"
           placeholder="مثال: 7:30 م" maxlength="10" data-time aria-describedby="{{ $name }}-error">
    <datalist id="{{ $name }}-list">
        @foreach (\App\Support\AmmanTime::timeSteps() as $t)
            <option value="{{ $t }}">
        @endforeach
    </datalist>
</x-field>
