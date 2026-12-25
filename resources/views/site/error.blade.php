{{-- E-900 on a page of the website (WEB-01 «خطأ الخادم»), in the page's language. Nothing here reads the database: it may be
     what failed. --}}
<!DOCTYPE html>
<html lang="{{ $lang }}" dir="{{ $lang === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('website.brand', [], 'en') }}</title>
    @include('site.fonts')
    <link rel="stylesheet" href="{{ asset('css/dania-site.css') }}">
</head>
<body class="site">
    <main class="wsec wempty">
        <div class="orn" aria-hidden="true"></div>
        <p>{{ __('messages.E-900', [], $lang) }}</p>
        <a class="wbtn" href="{{ request()->fullUrl() }}" data-retry>{{ __('website.retry', [], $lang) }}</a>
    </main>
</body>
</html>
