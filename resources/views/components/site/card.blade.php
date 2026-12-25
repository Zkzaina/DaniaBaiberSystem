{{--
    The one card of a catalogue item on the website (FSD 6.16): first photo, name, price by «طريقة عرض السعر»; the whole card
    opens WEB-06. «إخفاء» says «اسألنا عن السعر», which opens WhatsApp. A package adds «تشمل … عناصر», and a made-to-order
    product how many days it takes (A-72).
    wide: the package card of the prototype (its section on WEB-01, and WEB-03), with the first line of the description and
    «عرض التفاصيل والصور»; chosen: a package among «العناصر المميزة» of SET-12, framed in wine.
    level: of the heading; sizes: how wide the photo shows.
--}}
@props(['page', 'kind', 'item', 'wide' => false, 'chosen' => false, 'level' => 3, 'sizes' => '(max-width: 900px) 45vw, 290px'])
@php
    $name = $page->name($item);
    $address = $page->itemUrl($kind, $item);
    $photo = $item->photo_id ? \App\Support\WebsitePhotos::url($item->photo_id) : null;
    $extra = match (true) {
        $kind === 'package' => $page->t('includes', ['count' => $item->items_count]),
        $kind === 'product' && ! $item->isReady() && $item->lead_days !== null => $page->t('ready_in', ['days' => $item->lead_days]),
        default => null,
    };
@endphp
@if ($wide)
    <article {{ $attributes->class(['plan', 'chosen' => $chosen]) }} data-item="{{ $kind }}:{{ $item->id }}">
        <span class="cover"><x-site.photo :url="$photo" :alt="$name" :sizes="$sizes" /></span>
        <div class="plan-body">
            <div class="meta">
                <h{{ $level }}><bdi>{{ $name }}</bdi></h{{ $level }}>
                <x-site.price :page="$page" :item="$item" />
            </div>
            <div class="wmeta">{{ $extra }}</div>
            <p><bdi>{{ \Illuminate\Support\Str::before($page->description($item), "\n") }}</bdi></p>
            <a href="{{ $address }}" @class(['wbtn', 'o' => ! $chosen, 'go']) aria-label="{{ $page->t('details') }}: {{ $name }}">{{ $page->t('details') }} <span aria-hidden="true">{{ $page->lang === 'ar' ? '←' : '→' }}</span></a>
        </div>
    </article>
@else
    <article {{ $attributes->class(['wcard2']) }} data-item="{{ $kind }}:{{ $item->id }}">
        <span class="arch"><x-site.photo :url="$photo" :alt="$name" :sizes="$sizes" /></span>
        <h{{ $level }}><a href="{{ $address }}" class="go"><bdi>{{ $name }}</bdi></a></h{{ $level }}>
        <x-site.price :page="$page" :item="$item" />
        @if ($extra)
            <div class="wmeta">{{ $extra }}</div>
        @endif
    </article>
@endif
