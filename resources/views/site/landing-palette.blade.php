{{-- «لون الديكور» on the landing front of WEB-01: one button for each tone of WebsiteLanding::TONES. The script recolours the
     photos of the packages with the chosen one; none pressed leaves them as they are. --}}
<div class="palette" role="group" aria-label="{{ $page->t('landing.tone') }}">
    @foreach ($tones as $k => $tone)
        <button type="button" data-tone="{{ $k }}" aria-pressed="false" style="--tone:{{ $tone['color'] }}"><span></span>{{ $tone['name'] }}</button>
    @endforeach
</div>
