{{-- Phone field (FSD CMP-08). Accepts 0791234567, 791234567, +962791234567, 00962791234567
     or an international number with + (8 to 15 digits); a valid number is shown as «079 123 4567».
     Usage: <x-phone name="phone" label="رقم الهاتف" required wire:model="phone" />
     On the server: validate with new PhoneNumber, store Phone::parse($this->phone) (962791234567). --}}
@props(['name', 'label', 'required' => false])
<x-field :name="$name" :label="$label" :required="$required">
    <input id="{{ $name }}" type="tel" {{ $attributes->merge(['class' => 'in num']) }} inputmode="tel" dir="ltr" autocomplete="tel"
           maxlength="20" data-phone aria-describedby="{{ $name }}-error">
</x-field>
