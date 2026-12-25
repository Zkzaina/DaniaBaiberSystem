{{-- One DSH-01 card (US-062): the title, the big figure, the first five rows, «عرض الكل», and the empty text.
     When its figures cannot be read it shows E-900 with «إعادة المحاولة» (CMP-04), and the other cards still load. --}}
<section class="card dcard{{ ($data['bad'] ?? false) ? ' dcard-bad' : '' }}" aria-labelledby="dc-{{ $key }}" data-card="{{ $key }}">
    <div class="dh"><b id="dc-{{ $key }}">{{ $title }}</b></div>

    @if ($data === null)
        <p class="muted" data-error>{{ msg('E-900') }}</p>
        <button type="button" class="btn sm o" wire:click="$refresh" data-retry>إعادة المحاولة</button>
    @else
        <div class="dbig{{ $data['bad'] ? ' bad' : '' }}" data-big>{{ $data['big'] }}</div>

        @if (count($data['rows']))
            <ul class="drows">
                @foreach ($data['rows'] as $row)
                    @include('livewire.dashboards.row', ['row' => $row])
                @endforeach
            </ul>
        @else
            <p class="muted" data-empty>{{ $data['empty'] }}</p>
        @endif

        @if ($data['more'])
            <a class="btn sm o dmore" href="{{ $data['more'] }}" data-more>عرض الكل</a>
        @endif
    @endif
</section>
