{{-- A website photo in a size that suits the screen (6.16, NFR-03), loaded when it comes near; without a photo, the rose
     of the brand. sizes: how wide it shows; first: the photo at the top of the page, loaded at once. --}}
@props(['url' => null, 'alt' => '', 'sizes' => '100vw', 'first' => false])
@if ($url)
    @php($srcset = \App\Support\WebsitePhotos::srcset($url))
    <img {{ $attributes }} src="{{ \App\Support\WebsitePhotos::sized($url, 480) }}" @if ($srcset) srcset="{{ $srcset }}" sizes="{{ $sizes }}" @endif alt="{{ $alt }}" decoding="async" {!! $first ? 'fetchpriority="high"' : 'loading="lazy"' !!}>
@else
    <span {{ $attributes->class(['noimg']) }} aria-hidden="true"></span>
@endif
