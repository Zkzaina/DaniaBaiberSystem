{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach ($entries as [$page, $changed])
    <url>
        <loc>{{ $page->address() }}</loc>
@if ($changed)
        <lastmod>{{ $changed->toDateString() }}</lastmod>
@endif
@foreach (\App\Support\WebsitePage::LANGUAGES as $l)
        <xhtml:link rel="alternate" hreflang="{{ $l }}" href="{{ $page->address($l) }}"/>
@endforeach
    </url>
@endforeach
</urlset>
