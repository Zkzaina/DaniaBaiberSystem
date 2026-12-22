{{-- A stored phone number as the system shows it (FSD CMP-08): «079 123 4567» with «اتصال» and «واتساب».
     Usage: <x-phone-links :number="$customer->phone" /> (the number as stored, 962791234567). --}}
@props(['number'])
@if ($number)
    <span {{ $attributes->merge(['class' => 'phl']) }}>
        <span class="num" dir="ltr">{{ \App\Support\Phone::format($number) }}</span>
        <a class="btn sm o" href="{{ \App\Support\Phone::telHref($number) }}"><x-icon name="phone" /><span>اتصال</span></a>
        <a class="btn sm o" href="{{ \App\Support\Phone::whatsappHref($number) }}" target="_blank" rel="noopener"><x-icon name="wa" /><span>واتساب</span></a>
    </span>
@endif
