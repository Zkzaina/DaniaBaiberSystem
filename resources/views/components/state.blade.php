{{-- Screen states (FSD §6.0 CMP-04). kind: error | denied | notfound | session | empty | noresults.
     loading uses <x-skeleton>; no connection is the W-901 bar in the layout.
     empty: pass the screen's own title and text, and its create button in the slot when the role may create. --}}
@props(['kind', 'title' => null, 'text' => null])
@php
    [$title, $text] = match ($kind) {
        'error' => [null, msg('E-900')],
        'denied' => ['بدون صلاحية', msg('E-903')],
        'notfound' => [null, msg('E-904')],
        'session' => [null, msg('E-902')],
        'noresults' => [null, $text ?? 'لا توجد نتائج مطابقة.'],
        default => [$title, $text],
    };
@endphp
<div {{ $attributes->class(['state']) }} data-state="{{ $kind }}">
    <div class="orn" aria-hidden="true"></div>
    @if ($title)
        <h3>{{ $title }}</h3>
    @endif
    <p class="muted">{{ $text }}</p>
    @switch($kind)
        @case('error')
            <button type="button" class="btn o" onclick="location.reload()">إعادة المحاولة</button>
            @break
        @case('denied')
            <a class="btn" href="{{ url('/') }}">العودة للرئيسية</a>
            @break
        @case('notfound')
            <button type="button" class="btn o" data-back onclick="history.length > 1 ? history.back() : location.assign('{{ url('/') }}')">رجوع</button>
            @break
        @case('session')
            {{-- FSD: E-902 then AUTH-01. The move to the sign-in screen comes with US-001. --}}
            @break
        @default
            {{ $slot }}
    @endswitch
</div>
