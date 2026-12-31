{{--
    CMP-01 · the frame of every inner screen (US-088), as in the prototype's App.shell:
    side menu on the right from 1024 px (collapsible), fixed header (logo or «→», title, search, bell, avatar),
    bottom bar by role on a phone, and «المزيد» with the rest of the menu.
    Only what the user's role may open is listed; the routes check the same lists on the server.
--}}
@props(['title' => null, 'screen' => null])
@php
    use App\Support\Navigation;
    $user = auth()->user();
    $home = route($user->homeRoute());
    $isRoot = $screen && in_array($screen, Navigation::roots($user->role), true);
    $go = fn (string $id) => route(Navigation::routeName($id));
@endphp
<div class="app" x-data="{
        col: localStorage.getItem('dania.sideCol') === '1',
        more: false,
        avatar: false,
        toggle() { this.col = !this.col; localStorage.setItem('dania.sideCol', this.col ? '1' : '0'); },
     }"
     :class="{ col }"
     x-on:keydown.escape.window="more = false; avatar = false">

    <aside class="side" aria-label="القائمة">
        <div class="sbrand">
            <a href="{{ $home }}" data-home><img src="{{ asset('img/logo.jpg') }}" alt="شعار دانيا بيبرس"></a>
            <b>دانيا بيبرس</b>
        </div>
        <nav class="snav" data-side-menu>
            @foreach (Navigation::menu($user->role) as [$group, $items])
                @if ($group)
                    <div class="grp">{{ $group }}</div>
                @endif
                @foreach ($items as [$id, $label, $icon])
                    <a href="{{ $go($id) }}" title="{{ $label }}" data-go="{{ $id }}" @class(['on' => $id === $screen]) @if ($id === $screen) aria-current="page" @endif>
                        <x-icon :name="$icon" /><span>{{ $label }}</span>
                    </a>
                @endforeach
            @endforeach
        </nav>
        <button type="button" class="stog" data-collapse x-on:click="toggle()" :aria-expanded="!col" aria-label="طي القائمة" title="طي القائمة"><x-icon name="side" /></button>
    </aside>

    <div class="main">
        {{-- CMP-04: no connection (W-901) --}}
        <div class="netbar" id="netbar" role="alert" hidden>{{ msg('W-901') }}</div>

        {{-- «بيانات تجريبية», while demo bookings are in the database --}}
        <x-demo-bar />

        {{-- «واتساب غير مربوط», while no provider is connected --}}
        <x-wa-bar />

        <header class="hdr">
            @if ($isRoot)
                <a href="{{ $home }}" data-home><img class="logo" src="{{ asset('img/logo.jpg') }}" alt="الرئيسية"></a>
            @else
                <button type="button" class="ib" data-back data-home="{{ $home }}" aria-label="رجوع"><x-icon name="back" /></button>
            @endif
            <h1>{{ $title }}</h1>
            @if (Navigation::canSearch($user))
                <a class="ib" href="{{ $go('GEN-01') }}" data-search aria-label="البحث العام (Ctrl+K)" x-on:click.prevent="$dispatch('open-search')"><x-icon name="search" /></a>
            @endif
            <livewire:notifications.bell />

            <button type="button" class="ib" data-avatar aria-label="حسابي" aria-haspopup="menu" :aria-expanded="avatar" x-on:click="avatar = !avatar">
                {{-- the profile photo, or the first letter of the name (AUTH-04 field 1, US-003) --}}
                <span class="av" data-av>@if ($avatar = $user->avatarUrl())<img src="{{ $avatar }}" alt="">@else{{ $user->initial() }}@endif</span>
            </button>
            <div class="menu card" role="menu" data-avatar-menu x-show="avatar" x-cloak x-on:click.outside="if (!$event.target.closest('[data-avatar]')) avatar = false">
                <div class="who"><b>{{ $user->name }}</b><div class="small muted">{{ $user->role->label() }}</div></div>
                <div class="sep"></div>
                <a href="{{ $go('AUTH-04') }}" role="menuitem"><x-icon name="user" /> حسابي</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" role="menuitem" data-logout><x-icon name="out" /> تسجيل الخروج</button>
                </form>
            </div>
        </header>

        {{-- GEN-01 window (US-007): outside the header, so it covers the bottom bar too --}}
        @if (Navigation::canSearch($user))
            <livewire:search.global-search />
        @endif

        <main class="view" id="view">
            {{ $slot }}
        </main>
    </div>

    <nav class="bbar" aria-label="التنقل" data-bottom-bar>
        @foreach (Navigation::bar($user->role) as [$id, $label, $icon])
            @if ($id === 'MORE')
                <button type="button" data-go="MORE" x-on:click="more = true" aria-haspopup="dialog"><x-icon :name="$icon" /><span>{{ $label }}</span></button>
            @else
                <a href="{{ $go($id) }}" data-go="{{ $id }}" @class(['on' => $id === $screen, 'plus' => $icon === 'plus']) @if ($id === $screen) aria-current="page" @endif>
                    <x-icon :name="$icon" /><span>{{ $label }}</span>
                </a>
            @endif
        @endforeach
    </nav>

    {{-- «المزيد» on a phone: the rest of the menu, «حسابي» and «تسجيل الخروج» --}}
    <div class="ov sheet" data-more x-show="more" x-cloak x-on:click.self="more = false">
        <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="more-title">
            <div class="mdl-h"><h2 id="more-title">المزيد</h2><button type="button" class="ib" aria-label="إغلاق" x-on:click="more = false"><x-icon name="close" /></button></div>
            <div class="mdl-b">
                <div class="more">
                    @foreach (Navigation::more($user->role) as [$group, $items])
                        @if ($group)
                            <div class="grp">{{ $group }}</div>
                        @endif
                        @foreach ($items as [$id, $label, $icon])
                            <a href="{{ $go($id) }}" data-go="{{ $id }}"><x-icon :name="$icon" /><span>{{ $label }}</span></a>
                        @endforeach
                    @endforeach
                    <div class="sep"></div>
                    <a href="{{ $go('AUTH-04') }}"><x-icon name="user" /><span>حسابي</span></a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" data-logout><x-icon name="out" /><span>تسجيل الخروج</span></button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
