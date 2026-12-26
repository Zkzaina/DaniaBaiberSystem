{{--
    RPT-05 · الملخص الأسبوعي والشهري (US-080), on A4 portrait pages: the same parts as the screen, dealt out by the page
    engine (x-print-pages). The numbers come from App\Support\Reports\WeeklySummary and nowhere else.
--}}
@php
    use App\Support\Money;
    use App\Support\Reports\WeeklySummary;
    $s = $report['sales'];
@endphp
<x-print-pages :watermark="null">
    <x-slot:head>
        <div class="ph1">
            <img src="{{ $logo }}" alt="">
            <div class="grow">
                <div class="bn">دانيا بيبرس</div>
                <div class="sm" data-branch>{{ $branchName }}</div>
            </div>
            <div class="tt">
                الملخص {{ $typeLabel }}<br>
                <span class="sm" data-period>{{ $periodLabel }}</span>
            </div>
        </div>
    </x-slot:head>

    <section data-part="sales">
        <h3>المبيعات لكل فرع</h3>
        <table class="tbl">
            <thead><tr><th>الفرع</th><th>المبيعات</th><th>التغير عن الفترة السابقة</th></tr></thead>
            <tbody>
                @foreach ($s['rows'] as $r)
                    <tr>
                        <td>{{ $r['name'] }}</td>
                        <td class="num">{{ Money::format($r['fils']) }}</td>
                        <td class="num">{{ WeeklySummary::changeText($r['change']) }}</td>
                    </tr>
                @endforeach
                <tr><td><b>الإجمالي</b></td><td class="num"><b>{{ Money::format($s['total']) }}</b></td><td class="num"><b>{{ WeeklySummary::changeText($s['change']) }}</b></td></tr>
            </tbody>
        </table>
    </section>

    <section data-part="figures">
        <h3>الأرقام</h3>
        <table class="tbl">
            <tbody>
                <tr><td>عدد الحجوزات</td><td class="num">{{ $report['bookings'] }}</td></tr>
                <tr><td>ربح الفترة</td><td class="num">{{ Money::format($report['profit']) }}</td></tr>
                <tr><td>المستحق للفري لانسرز</td><td class="num">{{ Money::format($report['open']['freelancers']) }}</td></tr>
                <tr><td>المستحق للموردين</td><td class="num">{{ Money::format($report['open']['suppliers']) }}</td></tr>
                <tr><td>المناسبات القادمة (7 أيام)</td><td class="num">{{ $report['upcoming']['count'] }}</td></tr>
                <tr><td>متوسط التقييم</td><td class="num">{{ $report['rating']['average'] ?? '—' }} ({{ $report['rating']['count'] }} تقييم)</td></tr>
            </tbody>
        </table>
    </section>

    <section data-part="types">
        <h3>عدد الحجوزات حسب النوع</h3>
        <table class="tbl">
            <tbody>
                @forelse ($report['types'] as $t)
                    <tr><td>{{ $t['label'] }}</td><td class="num">{{ $t['count'] }}</td></tr>
                @empty
                    <tr><td class="muted">لا توجد حجوزات في هذه الفترة.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <section data-part="commissions">
        <h3>العمولات ونسب الحنة</h3>
        <table class="tbl">
            <thead><tr><th>الموظفة</th><th>العمولات</th><th>نسبة الحنة</th><th>الإجمالي</th></tr></thead>
            <tbody>
                @foreach ($report['commissions']['rows'] as $r)
                    <tr>
                        <td>{{ $r['name'] }}</td>
                        <td class="num">{{ Money::format($r['commission']) }}</td>
                        <td class="num">{{ Money::format($r['henna']) }}</td>
                        <td class="num">{{ Money::format($r['total']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>

    <section data-part="upcoming">
        <h3>المناسبات القادمة</h3>
        <table class="tbl">
            <thead><tr><th>رقم الحجز</th><th>التاريخ</th><th>النوع</th></tr></thead>
            <tbody>
                @foreach ($report['upcoming']['rows'] as $r)
                    <tr><td class="num">{{ $r['number'] }}</td><td class="num">{{ $r['date'] }}</td><td>{{ $r['type'] }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </section>
</x-print-pages>
