{{-- WEB-01 · الرئيسية (US-071), in the order of the FSD and the prototype: front, «عناصر مميزة», the four sections, a strip
     of the gallery, «من نحن», the branches. A part with nothing to show is not drawn. --}}
<x-layouts.site :page="$page">
    <section class="hero">
        <div class="htext">
            <div class="orn" aria-hidden="true"></div>
            <h1 dir="auto">{{ $page->text($home['title'] ?? null) }}</h1>
            <p dir="auto">{{ $page->text($home['sub'] ?? null) }}</p>
            <x-site.whatsapp class="wbtn" data-order :href="$page->whatsapp()">{{ $page->text($home['cta'] ?? null) ?: $page->t('order') }}</x-site.whatsapp>
        </div>
        {{-- the photos change every 5 seconds; the arrows and the dots are there from two photos on (#3) --}}
        <div class="himg" x-data="daniaHero({{ count($hero) }})">
            <div class="hframe">
                @forelse ($hero as $url)
                    <x-site.photo :url="$url" :alt="$page->t('photo', ['number' => $loop->iteration])" sizes="(max-width: 900px) 82vw, 360px" :first="$loop->first"
                        :class="$loop->first ? 'on' : ''" x-bind:class="{ on: at === {{ $loop->index }} }" data-hero="{{ $loop->index }}" />
                @empty
                    <x-site.photo />
                @endforelse
            </div>
            @if (count($hero) > 1)
                <div class="hctl">
                    <button type="button" class="hb" data-previous aria-label="{{ $page->t('previous') }}" x-on:click="go(at - 1)">‹</button>
                    @foreach ($hero as $url)
                        <button type="button" @class(['dot', 'on' => $loop->first]) data-dot="{{ $loop->index }}" aria-label="{{ $page->t('photo', ['number' => $loop->iteration]) }}"
                            x-bind:class="{ on: at === {{ $loop->index }} }" x-bind:aria-current="at === {{ $loop->index }}" x-on:click="go({{ $loop->index }})"></button>
                    @endforeach
                    <button type="button" class="hb" data-next aria-label="{{ $page->t('next') }}" x-on:click="go(at + 1)">›</button>
                </div>
            @endif
        </div>
    </section>

    @if ($featured->isNotEmpty())
        <section class="wsec" data-section="featured">
            <x-site.heading>{{ $page->t('featured') }}</x-site.heading>
            <div class="wgrid4">
                @foreach ($featured as $key => $item)
                    <x-site.card :page="$page" :kind="\Illuminate\Support\Str::before($key, ':')" :item="$item" />
                @endforeach
            </div>
        </section>
    @endif

    @foreach ($sections as $kind => $items)
        @php($screen = \App\Support\WebsitePage::KINDS[$kind][0])
        <section @class(['wsec', 'soft' => $kind === 'package']) data-section="{{ $kind }}">
            <x-site.heading>{{ $page->t('pages.'.$screen) }}</x-site.heading>
            <div class="{{ $kind === 'package' ? 'plan-row' : 'wgrid4' }}">
                @foreach ($items as $item)
                    @if ($kind === 'package')
                        <x-site.card :page="$page" :kind="$kind" :item="$item" wide :chosen="$featured->has('package:'.$item->id)" sizes="(max-width: 900px) 90vw, 400px" />
                    @else
                        <x-site.card :page="$page" :kind="$kind" :item="$item" />
                    @endif
                @endforeach
            </div>
            <div class="center"><a href="{{ $page->url($screen) }}" class="wbtn o" data-all aria-label="{{ $page->t('view_all') }}: {{ $page->t('pages.'.$screen) }}">{{ $page->t('view_all') }}</a></div>
        </section>
    @endforeach

    @if ($gallery->isNotEmpty())
        <section class="wsec" data-section="gallery">
            <x-site.heading>{{ $page->t('pages.WEB-07') }}</x-site.heading>
            <div class="gstrip">
                @foreach ($gallery as $photo)
                    <span class="arch"><x-site.photo :url="$photo['url']" :alt="$page->text($photo['cap'])" sizes="(max-width: 900px) 30vw, 190px" /></span>
                @endforeach
            </div>
            <div class="center"><a href="{{ $page->url('WEB-07') }}" class="wbtn o">{{ $page->t('full_gallery') }}</a></div>
        </section>
    @endif

    @if ($about !== '' || $aboutPhoto)
        <section class="wsec soft" data-section="about">
            <x-site.heading>{{ $page->t('about') }}</x-site.heading>
            <div class="aboutw">
                @if ($aboutPhoto)
                    <span class="arch"><x-site.photo :url="$aboutPhoto" sizes="230px" /></span>
                @endif
                <p dir="auto">{{ $about }}</p>
            </div>
        </section>
    @endif

    @if ($page->branches()->isNotEmpty())
        <section class="wsec" data-section="branches">
            <x-site.heading>{{ $page->t('our_branches') }}</x-site.heading>
            <div class="brgrid">
                @foreach ($page->branches() as $b)
                    <x-site.branch :page="$page" :branch="$b" />
                @endforeach
            </div>
        </section>
    @endif
</x-layouts.site>
