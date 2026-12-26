{{-- WEB-08 · الفروع وتواصل معنا (US-074), as the prototype: a card for every active branch of SET-03 in «الترتيب» order, the same
     card as on WEB-01, then the social accounts filled in SET-12. There is no contact form (A-95): a visitor calls, writes
     on WhatsApp or opens an account. --}}
<x-layouts.site :page="$page">
    <section class="wsec" data-section="branches">
        <x-site.heading level="1">{{ $page->t('pages.WEB-08') }}</x-site.heading>
        <div class="brgrid">
            @foreach ($page->branches() as $b)
                <x-site.branch :page="$page" :branch="$b" level="2" />
            @endforeach
        </div>
        @if ($social = $page->social())
            <div class="center" data-accounts>
                @foreach ($social as $key => $address)
                    <a class="wbtn o" href="{{ $address }}" target="_blank" rel="noopener" data-social="{{ $key }}">{{ $page->t($key) }}</a>
                @endforeach
            </div>
        @endif
    </section>
</x-layouts.site>
