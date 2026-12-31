{{-- «معاينة الموقع» (SET-12): the bar over a page drawn with unsaved content. SET-12 opened the page in a tab of its own, so
     closing it goes back to the changes still open there. --}}
@if ($page->preview !== null)
    <div class="pvbar">{{ $page->t('preview') }} · <a href="{{ route('set12') }}" onclick="if (window.opener) { window.close(); return false; }">{{ $page->t('back_to_content') }}</a></div>
@endif
