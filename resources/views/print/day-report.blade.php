{{--
    RPT-02 · تقرير التنظيم اليومي (US-077, CMP-12 and DOC-01's page engine): one card per booking, in time order. Each card is
    kept whole on its page (x-print-pages). The numbers and texts come from App\Support\Reports\DayReport only; nothing here
    shows a price, a cost or a fee. The remaining amount shows only when «إظهار المتبقي» is on (BR-146, A-89).
--}}
@php
    use App\Support\AmmanTime;
    use App\Support\Money;
@endphp
<style>
    .rcard-b { border: 1px solid #e0cfb4; border-radius: 6px; padding: 8px 10px; margin-bottom: 8px; }
    .rcard-b .rhd { display: flex; gap: 10px; flex-wrap: wrap; align-items: baseline; font-weight: 700; font-size: 13px; border-bottom: 1px solid #ecdcc4; padding-bottom: 4px; margin-bottom: 6px; }
    .rcard-b .rhd .num { font-size: 13px; }
    .rcard-b .rsub { font-size: 12px; color: #6d5d52; }
    .rcard-b h5 { margin: 8px 0 3px; }
    .rcard-b .rtl td, .rcard-b .rtl th { font-size: 11.5px; }
</style>
<x-print-pages :watermark="null">
    <x-slot:head>
        <div class="ph1">
            <img src="{{ $logo }}" alt="">
            <div class="grow">
                <div class="bn">دانيا بيبرس</div>
                <div class="sm" data-branch>{{ $branchName }} · {{ count($report['cards']) }} حجوزات</div>
            </div>
            <div class="tt">
                تقرير التنظيم — {{ AmmanTime::dayLabel($report['date']) }}<br>
                <span class="sm num" dir="ltr">{{ $report['date']->format('Y-m-d') }}</span>
            </div>
        </div>
    </x-slot:head>

    @foreach ($report['cards'] as $c)
        <section class="rcard-b" data-day-card="{{ $c['number'] }}">
            <div class="rhd">
                <span class="num">{{ $c['time'] }}</span>
                <span class="num" dir="ltr">{{ $c['number'] }}</span>
                <span>{{ $c['type'] }}@if ($c['event'] !== '') · {{ $c['event'] }} @endif</span>
                <span class="rsub">{{ $c['status'] }}</span>
            </div>

            <div class="kv2">
                <div><span>العميل</span><b>{{ $c['customer']['name'] !== '' ? $c['customer']['name'] : '—' }} @if ($c['customer']['phone'] !== '')<span class="num" dir="ltr">{{ $c['customer']['phone'] }}</span>@endif</b></div>
                @if ($c['place'] !== '' || $c['map'] !== '')
                    <div><span>المكان</span><b>{{ $c['place'] }} @if ($c['map'] !== '')<span dir="ltr">{{ $c['map'] }}</span>@endif</b></div>
                @endif
                <div><span>الفرع والمسؤولة</span><b>{{ $c['branch'] }} · {{ $c['responsible'] !== '' ? $c['responsible'] : '—' }}</b></div>
                @foreach ($c['lines'] as $group)
                    <div>
                        <span>{{ $group['label'] }}</span>
                        <b>@foreach ($group['items'] as $item){{ $item['text'] }}@if ($item['due']) (تسليم {{ $item['due'] }})@endif@if ($item['supplier'] !== null) — {{ $item['supplier'] !== '' ? $item['supplier'] : '—' }} · {{ $item['confirmed'] ? 'مؤكد' : 'غير مؤكد' }}@endif@if (! $loop->last)، @endif @endforeach</b>
                    </div>
                @endforeach
                @if ($c['task'] !== null)
                    <div><span>مهمة التجهيز</span><b>{{ $c['task'] }}</b></div>
                @endif
                @if ($c['notes'] !== '')
                    <div><span>ملاحظات</span><b>{{ $c['notes'] }}</b></div>
                @endif
                @if ($c['remaining'] !== null)
                    <div><span>المتبقي للتحصيل</span><b class="num">{{ Money::format($c['remaining']) }}</b></div>
                @endif
            </div>

            @if ($c['team'] !== [])
                <h5>الفريق</h5>
                <table class="rtl">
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
                <div class="kv2">
                    @if ($c['arrangements']['time'] !== '')
                        <div><span>الوقت</span><b>{{ $c['arrangements']['time'] }}</b></div>
                    @endif
                    @foreach ($c['arrangements']['rows'] as $row)
                        <div><span>{{ $row['name'] }}</span><b>{{ $row['value'] }}</b></div>
                    @endforeach
                    @foreach ($c['elements'] as $el)
                        <div><span>{{ $el['name'] }}</span><b>{{ $el['value'] }}</b></div>
                    @endforeach
                </div>
            @endif
        </section>
    @endforeach
</x-print-pages>
