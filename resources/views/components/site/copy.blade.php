{{-- «نسخ الرابط» (WEB-06 #6): copies the address of the page in its language, and says S-880 at the top for 4 seconds (CMP-14). --}}
@props(['page'])
<div x-data="daniaCopy()">
    <button type="button" class="wbtn o sm" data-copy="{{ $page->address() }}" x-on:click="copy($el.dataset.copy)">{{ $page->t('copy') }}</button>
    <div class="wtoast" role="status"><template x-if="copied"><span data-copied>{{ $page->message('S-880') }}</span></template></div>
</div>
