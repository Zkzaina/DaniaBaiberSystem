{{-- FSD §6.0 CMP-04 screen state for HTTP 404; an address of the public website shows WEB-10 in its own language (US-075) --}}
@if (\App\Support\WebsitePage::languageOf(request()))
    @include('site.not-found', ['page' => \App\Support\WebsitePage::notFound(request())])
@else
<x-layouts.app title="غير موجود">
    <x-state kind="notfound" />
</x-layouts.app>
@endif
