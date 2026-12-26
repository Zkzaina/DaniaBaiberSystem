{{-- One line of a DSH-01 card, as the prototype: the time or the first column, the text and its small lines, the status,
     the tags, the amount and the buttons. The whole line opens its booking (BKG-07) or its page: the link covers the line,
     and the buttons sit above it. --}}
<li class="drow{{ $row['red'] ? ' red' : '' }}" data-row>
    @if ($row['lead'])
        <span class="num" style="min-width:58px">{{ $row['lead'] }}</span>
    @endif

    <span class="drow-main">
        <a class="drow-link" @if ($row['href']) href="{{ $row['href'] }}" @endif>
            @if ($row['bold'])
                <b>{{ $row['title'] }}</b>
            @else
                <span @class(['num' => $row['num']])>{{ $row['title'] }}</span>
            @endif
            @if ($row['branch'])<span class="small muted"> · {{ $row['branch'] }}</span>@endif
            @if ($row['meta'])<span class="small muted drow-meta">{{ $row['meta'] }}</span>@endif
        </a>
    </span>

    @if ($row['when'])
        <span class="small num{{ $row['when_red'] ? ' red' : '' }}">{{ $row['when'] }}</span>
    @endif
    @if ($row['status'])
        <span class="bd {{ $row['status']['class'] }}">{{ $row['status']['text'] }}</span>
    @endif
    @foreach ($row['tags'] as $tag)
        <x-badge group="tag" :status="$tag" />
    @endforeach
    @if ($row['money'])
        <b class="num{{ $row['money_red'] ? ' red' : '' }}">{{ $row['money'] }}</b>
    @endif
    @if ($row['phone'])
        <x-phone-links class="act" :number="$row['phone']" />
    @endif
    @if ($row['pay'])
        <a class="btn sm act" href="{{ $row['pay'] }}" data-pay>تسجيل دفعة</a>
    @endif
</li>
