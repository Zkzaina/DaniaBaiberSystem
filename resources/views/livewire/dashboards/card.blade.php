{{-- One DSH-01 card (US-062), as the prototype: the icon and the title, the big figure (and its small text), the first five
     rows, «عرض الكل ←», and the empty text. When its figures cannot be read it shows E-900 with «إعادة المحاولة» (CMP-04),
     and the other cards still load. --}}
<section class="card dc{{ ($data['bad'] ?? false) ? ' dcard-bad' : '' }}" aria-labelledby="dc-{{ $key }}" data-card="{{ $key }}">
    <h3 id="dc-{{ $key }}"><x-icon :name="$icon" />{{ $title }}</h3>

    @if ($data === null)
        <div class="cerr" data-error><x-icon name="alert" />{{ msg('E-900') }}</div>
        <div class="foot">
            <button type="button" class="btn sm o" wire:click="$refresh" data-retry><x-icon name="refresh" /> إعادة المحاولة</button>
        </div>
    @else
        <div class="dbig{{ $data['bad'] ? ' bad' : '' }}" data-big>{{ $data['big'] }}@if ($data['sub'])<small> {{ $data['sub'] }}</small>@endif</div>

        @if (count($data['rows']))
            <ul class="lst">
                @foreach ($data['rows'] as $row)
                    @if ($row['day'])
                        <li class="dday">{{ $row['day'] }}</li>
                    @endif
                    @include('livewire.dashboards.row', ['row' => $row])
                @endforeach
            </ul>
        @else
            <p class="muted small" data-empty>{{ $data['empty'] }}</p>
        @endif

        @if ($data['more'])
            <div class="foot"><a class="btn sm g" href="{{ $data['more'] }}" data-more>عرض الكل ←</a></div>
        @endif
    @endif
</section>
