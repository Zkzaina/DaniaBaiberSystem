{{-- WEB-02 · الخدمات، WEB-03 · الباقات، WEB-04 · الكوشات والديكور، WEB-05 · المنتجات (US-071): the visible items of one kind,
     two in a row on a phone and four on a computer; no search and no filters (A-95). «عرض المزيد» opens the same page with
     24 more and goes on from the first new card. --}}
<x-layouts.site :page="$page" float>
    <section class="wsec">
        <x-site.heading level="1">{{ $page->t('pages.'.$page->screen) }}</x-site.heading>
        @if ($lead = $page->lead())
            <p class="lead" dir="auto">{{ $lead }}</p>
        @endif

        @if ($items->isEmpty())
            <div class="wempty" data-empty>
                <div class="orn" aria-hidden="true"></div>
                <p>{{ $page->message('W-880') }}</p>
                <x-site.whatsapp class="wbtn" :href="$page->whatsapp()">{{ $page->t('whatsapp') }}</x-site.whatsapp>
            </div>
        @else
            <div class="wgrid4">
                @foreach ($items as $item)
                    <x-site.card :page="$page" :kind="$kind" :item="$item" level="2" :wide="$kind === 'package'" :chosen="in_array($kind.':'.$item->id, $featured, true)"
                        :id="$loop->index > 0 && $loop->index % \App\Http\Controllers\WebsiteController::MORE === 0 ? 'item-'.$loop->iteration : null" />
                @endforeach
            </div>
            @if ($more)
                <div class="center"><a href="{{ $page->url($page->screen, ['show' => $more]) }}#item-{{ $items->count() + 1 }}" class="wbtn o" data-more rel="nofollow">{{ $page->t('more') }}</a></div>
            @endif
        @endif
    </section>
</x-layouts.site>
