{{-- A WhatsApp button of the website: opens the branch's chat with the ready message (BR-172), and is not drawn when
     no branch has a number. Usage: <x-site.whatsapp class="wbtn" :href="$page->whatsapp()">…</x-site.whatsapp> --}}
@props(['href' => null])
@if ($href)
    <a {{ $attributes }} href="{{ $href }}" target="_blank" rel="noopener"><x-icon name="wa" /><span>{{ $slot }}</span></a>
@endif
