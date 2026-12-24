{{-- One line of a DSH-01 card. The line opens its booking (BKG-07); «تسجيل دفعة» opens BKG-10 (a link, not a page in the list). --}}
@php
    $booking = $row['booking'] ?? null;
@endphp
<li class="drow{{ $row['red'] ? ' bad' : '' }}" data-row>
    @if (! empty($row['lines']))
        <div class="dmoney">
            <b>{{ $row['title'] }}</b>
            <dl class="sum">
                @foreach ($row['lines'] as $label => $value)
                    <div><dt>{{ $label }}</dt><dd class="num">{{ $value }}</dd></div>
                @endforeach
            </dl>
        </div>
    @else
        <div class="drow-main">
            @if ($booking)
                <a class="drow-link" href="{{ route('bkg07', $booking) }}">
                    <b>{{ $row['title'] }}</b>
                    @if ($row['meta'])<span class="muted small">{{ $row['meta'] }}</span>@endif
                    @if ($row['when'])<span class="small num">{{ $row['when'] }}</span>@endif
                </a>
            @else
                <span class="drow-link">
                    <b>{{ $row['title'] }}</b>
                    @if ($row['meta'])<span class="muted small">{{ $row['meta'] }}</span>@endif
                    @if ($row['when'])<span class="small num">{{ $row['when'] }}</span>@endif
                </span>
            @endif
        </div>
        @if ($row['money'])<span class="num">{{ $row['money'] }}</span>@endif
        @if ($row['phone'])<x-phone-links :number="$row['phone']" />@endif
        @if ($row['pay'])<a class="btn sm" href="{{ $row['pay'] }}" data-pay>تسجيل دفعة</a>@endif
    @endif
</li>
