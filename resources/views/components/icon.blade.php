{{-- A line icon from the prototype's set. Add an icon here when a story needs it. --}}
@props(['name'])
@php($paths = [
    'phone' => 'M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2',
    'wa' => 'M3.5 20.5l1.3-4.4A8.5 8.5 0 1112 20.5a8.4 8.4 0 01-4.1-1zM9 8.5c0 3.5 3 6.5 6.5 6.5l1-1.6-2-1-1 .9c-1-.4-2.1-1.5-2.5-2.5l.9-1-1-2z',
    'cal' => 'M4 6h16v14H4zM4 10h16M8 3v5M16 3v5',
    'back' => 'M9 6l6 6-6 6',
    'camera' => 'M4 8h3l2-3h6l2 3h3v11H4zM12 17a3.5 3.5 0 100-7 3.5 3.5 0 000 7z',
    'image' => 'M4 5h16v14H4zM4 16l5-5 4 4 3-3 4 4M15.5 9h.01',
    'eye' => 'M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12zM12 15a3 3 0 100-6 3 3 0 000 6z',
    'search' => 'M11 4a7 7 0 100 14 7 7 0 000-14zM20 20l-4-4',
    'filter' => 'M4 5h16l-6 8v6l-4-2v-4z',
    'close' => 'M6 6l12 12M18 6L6 18',
    'dl' => 'M12 4v11M7 10l5 5 5-5M4 20h16',
    'print' => 'M7 8V3h10v5M5 17H3v-8h18v8h-2M7 14h10v7H7z',
    'share' => 'M18 8a3 3 0 100-6 3 3 0 000 6zM6 15a3 3 0 100-6 3 3 0 000 6zM18 22a3 3 0 100-6 3 3 0 000 6zM8.6 13.5l6.8 4M15.4 6.5l-6.8 4',
    'eyeoff' =>'M3 3l18 18M10.6 6.1A9.8 9.8 0 0112 6c6.5 0 10 6 10 6a17 17 0 01-3.2 3.9M6.6 6.6C3.8 8.3 2 12 2 12s3.5 7 10 7a9.6 9.6 0 004.4-1',
])
<svg {{ $attributes->merge(['class' => 'i']) }} viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $paths[$name] }}"/></svg>
