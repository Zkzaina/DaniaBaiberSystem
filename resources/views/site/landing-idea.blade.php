{{-- One photo of «أفكار الديكور» on the landing front of WEB-01: a card that opens it enlarged (the script reads data-full).
     idea: url, cap and the size of the picture; number: its place in the list; sizes: how wide it shows. «tall» is a
     standing picture, which a phone draws narrower. --}}
@php
    $name = $page->text($idea['cap']);
    $place = sprintf('%02d', $number);
    if ($page->lang === 'ar') {   // as the design writes it: ٠١
        $place = strtr($place, ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩']);
    }
@endphp
<button type="button" @class(['idea', 'tall' => $idea['h'] > $idea['w']]) data-idea data-full="{{ $idea['url'] }}" aria-haspopup="dialog"
        aria-label="{{ $name !== '' ? $page->t('landing.enlarge_photo', ['name' => $name]) : $page->t('enlarge') }}">
    {{-- the shape of the picture keeps its place before it loads --}}
    <x-site.photo :url="$idea['url']" :srcset="$idea['srcset'] ?? null" :alt="$name" :sizes="$sizes" :style="$idea['w'] && $idea['h'] ? 'aspect-ratio:'.$idea['w'].'/'.$idea['h'] : null" />
    <span class="cap"><i>{{ $place }}</i><span class="name" dir="auto">{{ $name }}</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M3 9V3h6M15 3h6v6M3 15v6h6M21 15v6h-6"/></svg></span>
</button>
