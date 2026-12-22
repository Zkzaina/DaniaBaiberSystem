{{--
    CMP-12 · one A4 document, as in the prototype's print preview. The same page is shown in the preview,
    printed by the device and turned into PDF and PNG by Chrome (App\Support\Printing\Printer).
    On screen and in the image: one sheet with «صفحة 1 من 1» and the issue time at the bottom.
    On paper and in the PDF: the page number «صفحة 2 من 3» and the issue time at the bottom of every page.
--}}
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>{{ $doc->title }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Aref+Ruqaa:wght@400;700&family=Noto+Kufi+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        @page {
            size: A4 {{ $doc->landscape ? 'landscape' : 'portrait' }};
            margin: 12mm 12mm 16mm;
            @bottom-right { content: "صفحة " counter(page) " من " counter(pages); font: 9pt "Noto Kufi Arabic", sans-serif; color: #777; }
            @bottom-left { content: "أُصدر {{ $issued }}"; font: 9pt "Noto Kufi Arabic", sans-serif; color: #777; }
        }
        * { box-sizing: border-box; }
        html, body { margin: 0; background: #fff; }
        body { font: 13px/1.7 "Noto Kufi Arabic", sans-serif; color: #222; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .a4 { position: relative; display: flex; flex-direction: column; background: #fff; }
        .a4 > header { display: flex; align-items: center; gap: 12px; border-bottom: 3px double #b98948; padding-bottom: 10px; }
        .a4 > header img { width: 56px; height: 56px; border-radius: 50%; }
        .a4 > header .grow { flex: 1; }
        .a4 > header b { font: 28px "Aref Ruqaa", serif; color: #771d36; }
        .a4 > header .small { font-size: 11px; color: #555; }
        .a4 > header .ttl { font-weight: 700; }
        .a4 > main { padding: 14px 0; flex: 1; }
        .a4 > footer { margin-top: auto; display: flex; justify-content: space-between; font-size: 11px; color: #777; border-top: 1px solid #ddd; padding-top: 6px; }
        .wm { position: absolute; inset: 0; display: grid; place-items: center; font: 700 64px "Noto Kufi Arabic", sans-serif; color: #a0262f22; transform: rotate(-24deg); pointer-events: none; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 4px 6px; text-align: start; vertical-align: top; }
        th { background: #f6efe4; }
        tr { break-inside: avoid; }
        /* Numbers alone (phone numbers, dates) read left to right inside the Arabic page; amounts with «د.أ» stay as they are. */
        .num { font-variant-numeric: tabular-nums; unicode-bidi: plaintext; text-align: right; }

        @media screen {
            .a4 { width: {{ $doc->landscape ? 1123 : 794 }}px; min-height: {{ $doc->landscape ? 794 : 1123 }}px; padding: 5% 6%; }
        }
        @media print {
            .a4 > footer { display: none; }
            .wm { position: fixed; }
        }
    </style>
</head>
<body>
    <div class="a4">
        <header>
            <img src="{{ $logo }}" alt="">
            <div class="grow">
                <b>دانيا بيبرس</b>
                @if ($branch)
                    <div class="small">
                        {{ $branch->name }}@if ($branch->address_ar) · {{ $branch->address_ar }}@endif
                        @if ($branch->whatsapp) · <span dir="ltr">{{ \App\Support\Phone::format($branch->whatsapp) }}</span>@endif
                    </div>
                @endif
            </div>
            <div class="ttl">{{ $doc->title }}</div>
        </header>
        <main>{!! $doc->html !!}</main>
        <footer><span>صفحة 1 من 1</span><span>أُصدر {{ $issued }}</span></footer>
        @if ($doc->watermark)
            <div class="wm">{{ $doc->watermark }}</div>
        @endif
    </div>
</body>
</html>
