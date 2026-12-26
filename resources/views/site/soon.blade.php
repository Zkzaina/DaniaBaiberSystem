{{-- A page of a later story in the website's frame: «قيد البناء» (WEB-07 US-073, WEB-08 US-074, WEB-09 US-069). --}}
<x-layouts.site :page="$page">
    <section class="wsec">
        <x-site.heading level="1">{{ $page->t('pages.'.$page->screen) }}</x-site.heading>
        <p class="lead">{{ $page->t('soon') }}</p>
    </section>
</x-layouts.site>
