{{--
    The frame of every page of the public website (FSD 6.16 · US-071): head for search engines and shared links (NFR-17),
    header with the menu and the language button, foot with the branches and the social accounts.
    Usage: <x-layouts.site :page="$page"> … </x-layouts.site>, with $page an App\Support\WebsitePage.
    float: «اطلب عبر واتساب» at the bottom of the screen on a phone (WEB-02 to WEB-06); on WEB-06 it orders the page's item.
    It loads nothing of the internal system: its styles are css/dania-site.css and its script js/dania-site.js. Alpine
    (inside Livewire's file) runs only the menu on a phone, the photos of WEB-01, the photos, the branch and «نسخ الرابط» of
    WEB-06, and the enlarged photos of WEB-07.
--}}
@props(['page', 'float' => false, 'toggle' => false])
@php($whatsapp = match (true) { ! $float => null, $page->item !== null => $page->order(), default => $page->whatsapp() })
<!DOCTYPE html>
<html lang="{{ $page->lang }}" dir="{{ $page->direction() }}">
<head>
    @include('site.head')
    <link rel="stylesheet" href="{{ asset('css/dania-site.css') }}?v={{ filemtime(public_path('css/dania-site.css')) }}">
</head>
<body class="site" data-screen="{{ $page->screen }}" @if ($toggle) x-data="{ lang: '{{ $page->lang }}' }" @endif>
    @include('site.preview-bar')

    <header class="whd" x-data="{ open: false }" x-on:keydown.escape="if (open) { open = false; $refs.menu.focus(); }" x-on:click.outside="open = false">
        <a href="{{ $page->url('WEB-01') }}" class="wlogo" data-home><img src="{{ \App\Support\WebsitePhotos::logo() }}" alt="" width="58" height="58"><b>{{ $page->brand() }}</b></a>
        <button type="button" class="wmenu" data-menu x-ref="menu" aria-label="{{ $page->t('menu') }}" aria-expanded="false" x-bind:aria-expanded="open" x-on:click="open = ! open">☰</button>
        <nav class="wnav" aria-label="{{ $page->t('menu') }}" x-bind:class="{ open }">
            @foreach (array_keys(\App\Support\WebsitePage::MENU) as $screen)
                <a href="{{ $page->url($screen) }}" data-go="{{ $screen }}" @class(['on' => $on = $page->menuScreen() === $screen, 'pill' => $loop->last]) @if ($on) aria-current="page" @endif>{{ $page->t('pages.'.$screen) }}</a>
            @endforeach
        </nav>
        @if ($toggle)
            {{-- a page whose two languages are in one page (WEB-09): switch without a reload, so the form keeps its input --}}
            <button type="button" class="wlang" data-language x-on:click="lang = lang === 'ar' ? 'en' : 'ar'" x-text="lang === 'ar' ? 'English' : 'عربي'">English</button>
        @else
            <a href="{{ $page->inOtherLanguage() }}" class="wlang" data-language hreflang="{{ $page->lang === 'ar' ? 'en' : 'ar' }}" lang="{{ $page->lang === 'ar' ? 'en' : 'ar' }}">{{ $page->t('other_language') }}</a>
        @endif
    </header>

    <main class="wmain">{{ $slot }}</main>

    <footer @class(['wfoot', 'has-float' => $whatsapp])>
        <div class="dark">
            <h2>{{ $page->t('branches_in_irbid') }}</h2>
            <div class="fbrs">
                @foreach ($page->branches() as $b)
                    <div data-foot-branch="{{ $b->id }}">
                        <b>{{ $page->branch($b, 'name') }}</b>
                        @if ($number = $b->phone ?: $b->whatsapp)
                            <a href="{{ \App\Support\Phone::telHref($number) }}" class="num" dir="ltr">{{ \App\Support\Phone::format($number) }}</a>
                        @endif
                        <x-site.whatsapp class="chip2" :href="$page->whatsapp($b)">{{ $page->t('whatsapp') }}</x-site.whatsapp>
                    </div>
                @endforeach
            </div>
            @if ($social = $page->social())
                <div class="soc">
                    @foreach ($social as $key => $address)
                        <a href="{{ $address }}" target="_blank" rel="noopener" data-social="{{ $key }}">{{ $page->t($key) }}</a>
                    @endforeach
                </div>
            @endif
        </div>
        <p class="copy">© {{ $page->brand() }} {{ now()->year }}</p>
    </footer>

    <x-site.whatsapp class="wfloat" data-float data-order :href="$whatsapp">{{ $page->t('order') }}</x-site.whatsapp>

    <script src="{{ asset('js/dania-site.js') }}?v={{ filemtime(public_path('js/dania-site.js')) }}"></script>
    @livewireScripts
</body>
</html>
