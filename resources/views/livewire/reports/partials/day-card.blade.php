{{--
    RPT-02 · one booking of the day on the screen, as the prototype's orgCard (the .ocard). The same data as the print sheet
    (App\Support\Reports\DayReport): nothing here shows a price, a cost or a fee; the remaining amount only when it is on.
    $c is one card of DayReport::build()['cards'].
--}}
@php
    use App\Support\Money;
@endphp
<article class="ocard" data-day-card="{{ $c['number'] }}">
    <header>
        <b class="num">{{ $c['time'] }}</b>
        <a href="{{ route('bkg07', $c['bookingId']) }}" class="num" dir="ltr">{{ $c['number'] }}</a>
        <span>{{ $c['type'] }}@if ($c['event'] !== '') · {{ $c['event'] }}@endif</span>
        <span class="small muted">{{ $c['status'] }}</span>
    </header>

    <dl class="kv">
        <dt>العميل</dt>
        <dd>{{ $c['customer']['name'] !== '' ? $c['customer']['name'] : '—' }} @if ($c['customer']['phone'] !== '')<span class="num" dir="ltr">{{ $c['customer']['phone'] }}</span>@endif</dd>

        @if ($c['place'] !== '' || $c['map'] !== '')
            <dt>المكان</dt>
            <dd>{{ $c['place'] }} @if ($c['map'] !== '')<div class="small" dir="ltr" style="text-align:right">{{ $c['map'] }}</div>@endif</dd>
        @endif

        <dt>الفرع والمسؤولة</dt>
        <dd>{{ $c['branch'] }} · {{ $c['responsible'] !== '' ? $c['responsible'] : '—' }}</dd>

        @foreach ($c['lines'] as $group)
            <dt>{{ $group['label'] }}</dt>
            <dd>
                @foreach ($group['items'] as $item)
                    {{ $item['text'] }}@if ($item['due']) (تسليم {{ $item['due'] }})@endif@if ($item['supplier'] !== null) — {{ $item['supplier'] !== '' ? $item['supplier'] : '—' }} · <span @class(['red' => ! $item['confirmed']])>{{ $item['confirmed'] ? 'مؤكد' : 'غير مؤكد' }}</span>@endif@if (! $loop->last)، @endif
                @endforeach
            </dd>
        @endforeach

        @if ($c['task'] !== null)
            <dt>مهمة التجهيز</dt>
            <dd>{{ $c['task'] }}</dd>
        @endif

        @if ($c['notes'] !== '')
            <dt>ملاحظات</dt>
            <dd>{{ $c['notes'] }}</dd>
        @endif

        @if ($c['remaining'] !== null)
            <dt>المتبقي للتحصيل</dt>
            <dd><b class="num">{{ Money::format($c['remaining']) }}</b></dd>
        @endif
    </dl>

    @if ($c['team'] !== [])
        <h5>الفريق</h5>
        <table class="tbl sm">
            <thead><tr><th>الدور</th><th>الاسم</th><th>الرقم</th><th>التأكيد</th></tr></thead>
            <tbody>
                @foreach ($c['team'] as $m)
                    <tr>
                        <td>{{ $m['role'] }}</td>
                        <td>{{ $m['name'] }}</td>
                        <td class="num" dir="ltr">{{ $m['phone'] !== '' ? $m['phone'] : '—' }}</td>
                        <td>{{ $m['confirmed'] ? 'مؤكد' : 'غير مؤكد' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($c['arrangements']['rows'] !== [] || $c['arrangements']['time'] !== '' || $c['elements'] !== [])
        <h5>التنظيمات وعناصر الحفل</h5>
        <dl class="kv small">
            @if ($c['arrangements']['time'] !== '')
                <dt>الوقت</dt>
                <dd>{{ $c['arrangements']['time'] }}</dd>
            @endif
            @foreach ($c['arrangements']['rows'] as $row)
                <dt>{{ $row['name'] }}</dt>
                <dd>{{ $row['value'] }}</dd>
            @endforeach
            @foreach ($c['elements'] as $el)
                <dt>{{ $el['name'] }}</dt>
                <dd>{{ $el['value'] }}</dd>
            @endforeach
        </dl>
    @endif
</article>
