{{-- WEB-06 · صفحة العنصر و«اطلب عبر واتساب» (US-072), in the order of the FSD and the prototype: the way back, the photos, the
     name with «نسخ الرابط», the price, the description, what the kind adds, the branch, «اطلب عبر واتساب» and «عناصر مشابهة».
     Nothing here books or pays (BR-172): each «اطلب» opens the chosen branch's chat with the item's name and link. --}}
@php
    $item = $page->item;
    $name = $page->name($item);
    $list = $page->menuScreen();
    $branches = $page->chatBranches();
    $chosen = $page->chatBranch();
@endphp
<x-layouts.site :page="$page" float>
    <nav class="crumbs" aria-label="{{ $page->t('crumbs') }}">
        <a href="{{ $page->url('WEB-01') }}">{{ $page->t('pages.WEB-01') }}</a>
        <span aria-hidden="true">›</span>
        <a href="{{ $page->url($list) }}">{{ $page->t('pages.'.$list) }}</a>
        <span aria-hidden="true">›</span>
        <bdi aria-current="page">{{ $name }}</bdi>
    </nav>

    <section class="witem">
        <x-site.photos :page="$page" :urls="$photos" :name="$name" />

        <div class="winfo">
            <div class="row2">
                <h1><bdi>{{ $name }}</bdi></h1>
                <x-site.copy :page="$page" />
            </div>
            <x-site.price class="big" :page="$page" :item="$item" order />

            @if ($description = $page->description($item))
                <div class="wdesc" dir="auto">{{ $description }}</div>
            @endif

            {{-- the package: what it holds, with the quantity when there is more than one, and no prices --}}
            @if ($contents)
                <h2>{{ $page->t('contents') }}</h2>
                <ul class="dia" data-contents>
                    @foreach ($contents as [$row, $qty])
                        <li><bdi>{{ $page->name($row) }}</bdi>@if ($qty > 1)<span class="num"> × {{ $qty }}</span>@endif</li>
                    @endforeach
                </ul>
            @endif

            {{-- the kosha: its groups and options, only to know them; they are chosen with the branch --}}
            @if ($options)
                <h2>{{ $page->t('options') }}</h2>
                <div data-options>
                    @foreach ($options as $group => $values)
                        <p dir="auto"><b>{{ $group }}:</b> {{ implode('، ', $values) }}</p>
                    @endforeach
                </div>
            @endif

            @if ($page->kind === 'product' && ! $item->isReady() && $item->lead_days !== null)
                <p class="wmeta" data-lead>{{ $page->t('lead_time', ['days' => $item->lead_days]) }}</p>
            @endif

            {{-- the branch decides which number the chats open (#3) --}}
            @if ($branches->count() > 1)
                <div class="wbr" role="group" aria-labelledby="branch" x-data="daniaBranch({{ $chosen->id }})">
                    <div class="lbl" id="branch">{{ $page->t('branch') }}</div>
                    @foreach ($branches as $b)
                        <button type="button" @class(['chip2', 'on' => $b->is($chosen)]) data-choose="{{ $b->id }}" data-chat="{{ $page->order($b) }}" aria-pressed="{{ $b->is($chosen) ? 'true' : 'false' }}"
                            x-bind:class="{ on: branch === {{ $b->id }} }" x-bind:aria-pressed="branch === {{ $b->id }}" x-on:click="choose({{ $b->id }}, $el.dataset.chat)"><bdi>{{ $page->branch($b, 'name') }}</bdi></button>
                    @endforeach
                </div>
            @endif
            <x-site.whatsapp class="wbtn big" data-order :href="$page->order()">{{ $page->t('order') }}</x-site.whatsapp>
        </div>
    </section>

    @if ($similar->isNotEmpty())
        <section class="wsec" data-section="similar">
            <x-site.heading>{{ $page->t('similar') }}</x-site.heading>
            <div class="wgrid4">
                @foreach ($similar as $other)
                    <x-site.card :page="$page" :kind="$page->kind" :item="$other" />
                @endforeach
            </div>
        </section>
    @endif
</x-layouts.site>
