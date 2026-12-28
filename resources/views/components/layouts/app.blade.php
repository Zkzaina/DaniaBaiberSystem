@props(['title' => null, 'bare' => false, 'screen' => null])
@php($shell = ! $bare && auth()->check())
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @auth
        {{-- US-089: unsaved inputs are kept on the device per user --}}
        <meta name="dania-user" content="{{ auth()->id() }}">
    @endauth
    <title>{{ $title ? $title.' · ' : '' }}دانيا بيبرس</title>
    {{-- US-003 AC-5: the system on the phone's home screen, without the browser's bar (NFR-16) --}}
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('img/app-192.png') }}">
    <meta name="theme-color" content="#fffaf2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Aref+Ruqaa:wght@400;700&family=Noto+Kufi+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/dania.css') }}?v={{ filemtime(public_path('css/dania.css')) }}">
    @livewireStyles
</head>
<body>
    @if ($shell)
        {{-- CMP-01: header, side menu and bottom bar by role (US-088) --}}
        <x-shell :title="$title" :screen="$screen">{{ $slot }}</x-shell>
    @else
        {{-- CMP-04: no connection (W-901) --}}
        <div class="netbar" id="netbar" role="alert" hidden>{{ msg('W-901') }}</div>

        {{-- bare: full-width screens without the inner frame, such as AUTH-01 --}}
        <main @class(['view' => ! $bare]) id="view">
            {{ $slot }}
        </main>
    @endif

    {{-- CMP-14: messages at the top of the screen --}}
    <div class="toasts" role="status" aria-live="polite"></div>

    <script>
        window.DaniaMsg = @json(\App\Support\Msg::forBrowser());
        window.DaniaFlash = @json(array_values(array_filter([session('toast')])));
        @if (session()->has('last_phone'))
            // AUTH-01: the last number is kept on this device only when «تذكرني» was ticked
            try {
                const p = @json(session('last_phone'));
                p ? localStorage.setItem('dania.lastPhone', p) : localStorage.removeItem('dania.lastPhone');
            } catch (e) {}
        @endif
    </script>
    @livewireScripts
    <script src="{{ asset('js/dania.js') }}?v={{ filemtime(public_path('js/dania.js')) }}"></script>
    <script src="{{ asset('js/dania-fields.js') }}?v={{ filemtime(public_path('js/dania-fields.js')) }}"></script>
    <script src="{{ asset('js/dania-photos.js') }}?v={{ filemtime(public_path('js/dania-photos.js')) }}"></script>
</body>
</html>
