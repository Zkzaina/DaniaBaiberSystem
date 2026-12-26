{{-- A page of the website with nothing to show (WEB-02 to WEB-05, WEB-07): W-880 and the way to WhatsApp. --}}
@props(['page'])
<div class="wempty" data-empty>
    <div class="orn" aria-hidden="true"></div>
    <p>{{ $page->message('W-880') }}</p>
    <x-site.whatsapp class="wbtn" :href="$page->whatsapp()">{{ $page->t('whatsapp') }}</x-site.whatsapp>
</div>
