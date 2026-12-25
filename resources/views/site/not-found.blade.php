{{-- WEB-10 · الصفحة غير موجودة (US-075), as the prototype: for any address under /ar or /en that opens nothing, an item
     that no longer shows on the website included. errors/404 draws it, so it is always sent with HTTP 404. --}}
<x-layouts.site :page="$page">
    <section class="wsec wnf">
        <div class="orn" aria-hidden="true"></div>
        <h1>{{ $page->t('not_found') }}</h1>
        <div class="center">
            <a class="wbtn" href="{{ $page->url('WEB-01') }}" data-back>{{ $page->t('back_home') }}</a>
            <x-site.whatsapp class="wbtn o" data-ask :href="$page->whatsapp()">{{ $page->t('contact') }}</x-site.whatsapp>
        </div>
    </section>
</x-layouts.site>
