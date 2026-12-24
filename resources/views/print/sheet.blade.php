{{--
    CMP-12 · an A4 sheet whose html is the whole page, with its own letterhead (PrintDocument letterhead: false), such as
    the receipt (DOC-02). Same fonts and paper as print.page; nothing is added around the html and the paper has no
    margin of its own, so the html leaves the space it needs at the edges.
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
        @page { size: A4 {{ $doc->landscape ? 'landscape' : 'portrait' }}; margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; background: #fff; }
        body { font: 12.5px/1.7 "Noto Kufi Arabic", sans-serif; color: #222; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .num { font-variant-numeric: tabular-nums; }
        .wm { position: absolute; inset: 0; display: grid; place-items: center; font: 700 80px "Noto Kufi Arabic", sans-serif; color: #a0262f; opacity: .12; transform: rotate(-24deg); pointer-events: none; }

        @media screen {
            .a4 { width: {{ $doc->landscape ? 1123 : 794 }}px; min-height: {{ $doc->landscape ? 794 : 1123 }}px; }
        }
    </style>
</head>
<body>
    <div class="a4">{!! $doc->html !!}</div>
</body>
</html>
