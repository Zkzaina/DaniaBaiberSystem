{{-- What a page of the website tells search engines and shared links (NFR-17), and the brand's fonts: the same lines in the
     frame of every page (<x-layouts.site>) and in the landing front of WEB-01 (site.landing). The page adds its own styles. --}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $page->title() }}</title>
<meta name="description" content="{{ $page->metaDescription() }}">
@if ($page->indexed)
    <link rel="canonical" href="{{ $page->address() }}">
    @foreach (\App\Support\WebsitePage::LANGUAGES as $l)
        <link rel="alternate" hreflang="{{ $l }}" href="{{ $page->address($l) }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ $page->address('ar') }}">
@else
    <meta name="robots" content="noindex">
@endif
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ $page->brand() }}">
<meta property="og:title" content="{{ $page->title() }}">
<meta property="og:description" content="{{ $page->metaDescription() }}">
<meta property="og:url" content="{{ $page->address() }}">
<meta property="og:image" content="{{ $page->image() }}">
<meta property="og:locale" content="{{ $page->lang === 'ar' ? 'ar_JO' : 'en_US' }}">
@include('site.fonts')
