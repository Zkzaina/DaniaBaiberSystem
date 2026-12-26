{{-- A branch card (WEB-01 #7 and WEB-08): name, address and hours in the page's language; each button only when SET-03 has
     its value. level: of the heading. --}}
@props(['page', 'branch', 'level' => 3])
<article class="brc" data-branch="{{ $branch->id }}">
    <h{{ $level }}><bdi>{{ $page->branch($branch, 'name') }}</bdi></h{{ $level }}>
    @if ($address = $page->branch($branch, 'address'))
        <p><bdi>{{ $address }}</bdi></p>
    @endif
    @if ($hours = $page->branch($branch, 'hours'))
        <p class="small"><bdi>{{ $hours }}</bdi></p>
    @endif
    <div class="brbtn">
        @if ($branch->phone)
            <a class="wbtn o sm" href="{{ \App\Support\Phone::telHref($branch->phone) }}" data-call>{{ $page->t('call') }}</a>
        @endif
        <x-site.whatsapp class="wbtn sm" :href="$page->whatsapp($branch)">{{ $page->t('whatsapp') }}</x-site.whatsapp>
        @if ($branch->map_url)
            <a class="wbtn o sm" href="{{ $branch->map_url }}" target="_blank" rel="noopener" data-map>{{ $page->t('map') }}</a>
        @endif
    </div>
</article>
