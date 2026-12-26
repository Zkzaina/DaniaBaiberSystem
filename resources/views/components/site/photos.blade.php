{{--
    The photos of an item (WEB-06 #1, #2): one at a time in a row that a finger moves, the arrows and the small photos only
    with more than one, and a tap on the large one opens it enlarged (<x-site.enlarged>). With no photo, the rose of the brand.
    urls: from WebsitePhotos::of(); name: the item's name, the caption too.
--}}
@props(['page', 'urls', 'name'])
<div class="wgal" x-data="daniaPhotos({{ count($urls) }})">
    <div class="wmainimg">
        @if ($urls)
            <div class="wrow" x-ref="row" x-on:scroll.passive="moved()">
                @foreach ($urls as $url)
                    <button type="button" data-zoom="{{ $loop->index }}" aria-label="{{ $page->t('enlarge') }}: {{ $name }}"
                        x-bind:tabindex="at === {{ $loop->index }} ? 0 : -1" x-on:click="$dispatch('enlarge', {{ $loop->index }})">
                        <x-site.photo :url="$url" :alt="$name" sizes="(max-width: 900px) 90vw, 640px" :first="$loop->first" />
                    </button>
                @endforeach
            </div>
        @else
            <x-site.photo />
        @endif
    </div>
    @if (count($urls) > 1)
        <div class="wthumbs">
            <button type="button" class="hb" data-previous aria-label="{{ $page->t('previous') }}" x-on:click="go(at - 1)">‹</button>
            @foreach ($urls as $url)
                <button type="button" @class(['wth', 'on' => $loop->first]) data-photo="{{ $loop->index }}" aria-label="{{ $page->t('photo', ['number' => $loop->iteration]) }}"
                    x-bind:class="{ on: at === {{ $loop->index }} }" x-bind:aria-current="at === {{ $loop->index }}" x-on:click="go({{ $loop->index }})">
                    <img src="{{ \App\Support\WebsitePhotos::sized($url, 160) }}" alt="" width="64" height="64" loading="lazy" decoding="async"></button>
            @endforeach
            <button type="button" class="hb" data-next aria-label="{{ $page->t('next') }}" x-on:click="go(at + 1)">›</button>
        </div>
    @endif
</div>
@if ($urls)
    <x-site.enlarged :page="$page" :photos="array_map(fn ($url) => [$url, $name], $urls)" />
@endif
