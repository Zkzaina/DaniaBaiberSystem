{{-- A website photo in a size that suits the screen (6.16, NFR-03), loaded when it comes near; without a photo, the rose
     of the brand. sizes: how wide it shows; width: one width in place of the choice, so that a photo narrower than its copies
     shows at its own size (the enlarged view); first: the photo at the top of the page, loaded at once; srcset: the
     copies to choose from of a photo the website makes no copies of (one delivered with the landing page). --}}
@props(['url' => null, 'alt' => '', 'sizes' => '100vw', 'width' => null, 'first' => false, 'srcset' => null])
@if ($url)
    @php($srcset = $width ? null : ($srcset ?? \App\Support\WebsitePhotos::srcset($url)))
    <img {{ $attributes }} src="{{ \App\Support\WebsitePhotos::sized($url, $width ?? 480) }}" @if ($srcset) srcset="{{ $srcset }}" sizes="{{ $sizes }}" @endif alt="{{ $alt }}" decoding="async" {!! $first ? 'fetchpriority="high"' : 'loading="lazy"' !!}>
@else
    <span {{ $attributes->class(['noimg']) }} aria-hidden="true"></span>
@endif
