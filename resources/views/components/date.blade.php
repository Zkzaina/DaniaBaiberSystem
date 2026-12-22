{{-- Date field (FSD CMP-09): typed as dd/mm/yyyy or picked from the calendar
     (month names used in Jordan, week starting Saturday). Wrong date: E-005.
     Usage: <x-date name="event_date" label="تاريخ المناسبة" required wire:model="event_date" />
     On the server: validate with new DateField, read AmmanTime::parseDate($this->event_date). --}}
@props(['name', 'label', 'required' => false])
<x-field :name="$name" :label="$label" :required="$required" class="dp">
    <div class="row">
        <input id="{{ $name }}" {{ $attributes->merge(['class' => 'in num']) }} dir="ltr" inputmode="numeric" autocomplete="off"
               placeholder="dd/mm/yyyy" maxlength="10" data-date aria-describedby="{{ $name }}-error">
        <button type="button" class="ib" data-dpick="{{ $name }}" aria-label="اختيار التاريخ"><x-icon name="cal" /></button>
    </div>
</x-field>
