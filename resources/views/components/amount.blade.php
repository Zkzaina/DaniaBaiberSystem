{{-- Amount field (FSD CMP-07). Decimal keypad, up to three decimals, shown as «1,500.500 د.أ» under it.
     zero: price fields accept zero (E-004); payment and cost fields do not (E-003, the default).
     Usage: <x-amount name="price" label="السعر" required zero wire:model="price" />
     On the server: Money::parse($this->price) gives the fils; validate with Amount::zeroOrMore() or Amount::positive(). --}}
@props(['name', 'label', 'required' => false, 'zero' => false])
<x-field :name="$name" :label="$label" :required="$required">
    <div class="row">
        <input id="{{ $name }}" {{ $attributes->merge(['class' => 'in num']) }} inputmode="decimal" dir="ltr" autocomplete="off"
               data-amount="{{ $zero ? 'zero' : 'pos' }}" aria-describedby="{{ $name }}-fmt {{ $name }}-error">
        <span class="muted">{{ \App\Support\Money::UNIT }}</span>
    </div>
    <div class="hint num" id="{{ $name }}-fmt" data-fmt wire:ignore></div>
</x-field>
