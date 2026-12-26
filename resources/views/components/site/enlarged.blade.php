{{--
    The enlarged view of the website's photos (WEB-06 #2 · US-072, WEB-07 #3 · US-073): over the whole screen, moved with the
    arrows, the arrow keys or a finger; «×», Escape or a tap beside the photo closes it and gives the focus back.
    tabindex: a tap on a photo leaves the focus in here, so the keyboard goes on working; the row of photos takes the focus
    first, because a part of a page that moves must be reached with the keyboard too (NFR-14).
    photos: a list of [address, caption]; the caption may be empty. One on a page, opened at a photo with $dispatch('enlarge', 2).
--}}
@props(['page', 'photos'])
@php($forward = $page->lang === 'ar' ? 'left' : 'right')
<div class="wlb" data-enlarged tabindex="-1" role="dialog" aria-modal="true" aria-label="{{ $page->t('enlarge') }}" x-data="daniaPhotos({{ count($photos) }})"
    x-bind:class="{ open }" x-trap.inert.noscroll="open" x-on:enlarge.window="show($event.detail)" x-on:keydown.escape="open = false"
    x-on:keydown.{{ $forward }}.prevent="go(at + 1)" x-on:keydown.{{ $forward === 'left' ? 'right' : 'left' }}.prevent="go(at - 1)">
    <div class="wrow" @if (count($photos) > 1) tabindex="0" @endif x-ref="row" x-on:scroll.passive="moved()">
        @foreach ($photos as [$url, $caption])
            <figure x-on:click.self="open = false">
                <x-site.photo :url="$url" :alt="$caption === '' ? $page->t('photo', ['number' => $loop->iteration]) : ''" width="960" />
                <figcaption><bdi>{{ $caption }}</bdi></figcaption>
            </figure>
        @endforeach
    </div>
    @if (count($photos) > 1)
        <button type="button" class="nv p" data-previous aria-label="{{ $page->t('previous') }}" x-on:click="go(at - 1)">‹</button>
        <button type="button" class="nv n" data-next aria-label="{{ $page->t('next') }}" x-on:click="go(at + 1)">›</button>
    @endif
    <button type="button" class="x" data-close aria-label="{{ $page->t('close') }}" x-on:click="open = false">×</button>
</div>
