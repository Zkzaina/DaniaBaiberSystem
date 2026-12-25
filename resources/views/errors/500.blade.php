{{-- FSD §6.0 CMP-04 screen state for HTTP 500; a page of the public website says it in its own language (US-071) --}}
@if ($lang = \App\Support\WebsitePage::languageOf(request()))
    @include('site.error', ['lang' => $lang])
@else
<x-layouts.app title="خطأ">
    <x-state kind="error" />
</x-layouts.app>
@endif
