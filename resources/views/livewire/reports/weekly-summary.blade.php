{{-- RPT-05 · الملخص الأسبوعي والشهري (US-080): the filters, the summary cards, then the sections that fold (a details element, so it
     folds on a phone without a script). The numbers come from App\Support\Reports\WeeklySummary. --}}
@php
    use App\Support\Reports\WeeklySummary;
    $isWeek = $report['type'] === WeeklySummary::WEEK;
@endphp
<div>
    <div class="ph">
        <h2>الملخص {{ $isWeek ? 'الأسبوعي' : 'الشهري' }}</h2>
    </div>

    <div class="row" style="gap:12px;flex-wrap:wrap;align-items:flex-end" data-filters>
        <x-field name="type" label="النوع">
            <select id="type" class="sel" wire:model.live="type" data-type>
                <option value="{{ WeeklySummary::MONTH }}">شهر</option>
                <option value="{{ WeeklySummary::WEEK }}">أسبوع</option>
            </select>
        </x-field>
        <x-field name="branch" label="الفرع">
            <select id="branch" class="sel" wire:model.live="branch" data-branch>
                <option value="">الكل</option>
                @foreach ($branches as $br)
                    <option value="{{ $br->id }}">{{ $br->name }}</option>
                @endforeach
            </select>
        </x-field>
    </div>

    <div class="row" style="gap:8px;align-items:center;margin:10px 0" data-period>
        <button type="button" class="btn o" wire:click="move(-1)" data-prev>السابق</button>
        <b class="num" data-period-label>{{ $periodLabel }}</b>
        <button type="button" class="btn o" wire:click="move(1)" data-next>التالي</button>
    </div>

    <div class="row" style="gap:8px;flex-wrap:wrap;margin:8px 0">
        <button type="button" class="btn o" data-print wire:click="$toggle('showPrint')">طباعة</button>
        <button type="button" class="btn o" data-export wire:click="export">تصدير إكسل</button>
    </div>

    @if ($sheet)
        <x-doc-page :sheet="$sheet" note="الملخص على ورقة A4 عمودي" />
    @endif

    @if ($report['pending'] > 0)
        <div class="banner w" data-w760>{{ msg('W-760', ['العدد' => $report['pending']]) }}</div>
    @endif

    @php($s = $report['sales'])
    <div data-cards style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;margin:12px 0">
        <div class="card" data-card="sales">
            <div class="small">المبيعات</div>
            <b class="num">{{ money($s['total']) }}</b>
            <div class="small" data-change="sales">{{ WeeklySummary::changeText($s['change']) }} عن الفترة السابقة</div>
        </div>
        <div class="card" data-card="bookings">
            <div class="small">عدد الحجوزات</div>
            <b class="num">{{ $report['bookings'] }}</b>
        </div>
        <div class="card" data-card="profit">
            <div class="small">ربح الفترة</div>
            <b class="num">{{ money($report['profit']) }}</b>
        </div>
        <div class="card" data-card="open-payables">
            <div class="small">المستحق للفري لانسرز</div>
            <b class="num"><a href="{{ route('fin02', ['quick' => 'due']) }}" data-open-freelancers>{{ money($report['open']['freelancers']) }}</a></b>
        </div>
        <div class="card" data-card="open-suppliers">
            <div class="small">المستحق للموردين</div>
            <b class="num"><a href="{{ route('fin02', ['quick' => 'due']) }}" data-open-suppliers>{{ money($report['open']['suppliers']) }}</a></b>
        </div>
        <div class="card" data-card="upcoming">
            <div class="small">المناسبات القادمة (7 أيام)</div>
            <b class="num">{{ $report['upcoming']['count'] }}</b>
        </div>
        <div class="card" data-card="rating">
            <div class="small">متوسط التقييم</div>
            <b class="num">{{ $report['rating']['average'] ?? '—' }}</b>
            <div class="small">{{ $report['rating']['count'] }} تقييم</div>
        </div>
    </div>

    @if ($report['empty'])
        <p data-empty>لا توجد حركات في هذه الفترة.</p>
    @endif

    {{-- المبيعات لكل فرع --}}
    <details class="card" open data-section="sales" style="margin-bottom:10px">
        <summary><b>المبيعات لكل فرع</b></summary>
        <div class="scroll" style="padding:0">
            <table class="tbl">
                <thead><tr><th>الفرع</th><th>المبيعات</th><th>التغير عن الفترة السابقة</th></tr></thead>
                <tbody>
                    @foreach ($s['rows'] as $r)
                        <tr>
                            <td>{{ $r['name'] }}</td>
                            <td class="num">{{ money($r['fils']) }}</td>
                            <td class="num">{{ WeeklySummary::changeText($r['change']) }}</td>
                        </tr>
                    @endforeach
                    <tr>
                        <td><b>الإجمالي</b></td>
                        <td class="num"><b>{{ money($s['total']) }}</b></td>
                        <td class="num"><b>{{ WeeklySummary::changeText($s['change']) }}</b></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </details>

    {{-- عدد الحجوزات حسب النوع --}}
    <details class="card" open data-section="types" style="margin-bottom:10px">
        <summary><b>عدد الحجوزات حسب النوع</b></summary>
        <div class="scroll" style="padding:0">
            <table class="tbl">
                <thead><tr><th>النوع</th><th>العدد</th></tr></thead>
                <tbody>
                    @forelse ($report['types'] as $t)
                        <tr><td>{{ $t['label'] }}</td><td class="num">{{ $t['count'] }}</td></tr>
                    @empty
                        <tr><td colspan="2" class="muted">لا توجد حجوزات في هذه الفترة.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </details>

    {{-- العمولات والحنة لكل موظفة --}}
    <details class="card" open data-section="commissions" style="margin-bottom:10px">
        <summary><b>العمولات ونسب الحنة</b></summary>
        <div class="scroll" style="padding:0">
            <table class="tbl" data-commissions>
                <thead><tr><th>الموظفة</th><th>العمولات</th><th>نسبة الحنة</th><th>الإجمالي</th></tr></thead>
                <tbody>
                    @forelse ($report['commissions']['rows'] as $r)
                        <tr>
                            <td>{{ $r['name'] }}</td>
                            <td class="num">{{ money($r['commission']) }}</td>
                            <td class="num">{{ money($r['henna']) }}</td>
                            <td class="num"><b>{{ money($r['total']) }}</b></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="muted">لا توجد عمولات في هذه الفترة.</td></tr>
                    @endforelse
                </tbody>
                @if ($report['commissions']['rows'] !== [])
                    <tfoot>
                        <tr>
                            <td><b>الإجمالي</b></td>
                            <td class="num"><b>{{ money($report['commissions']['total']['commission']) }}</b></td>
                            <td class="num"><b>{{ money($report['commissions']['total']['henna']) }}</b></td>
                            <td class="num"><b>{{ money($report['commissions']['total']['total']) }}</b></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </details>

    {{-- المناسبات القادمة: أول 10 خلال 7 أيام بعد نهاية الفترة --}}
    <details class="card" open data-section="upcoming" style="margin-bottom:10px">
        <summary><b>المناسبات القادمة</b> <span class="small">(أول 10 خلال 7 أيام بعد الفترة)</span></summary>
        <div class="scroll" style="padding:0">
            <table class="tbl">
                <thead><tr><th>رقم الحجز</th><th>التاريخ</th><th>النوع</th></tr></thead>
                <tbody>
                    @forelse ($report['upcoming']['rows'] as $r)
                        <tr>
                            <td><a href="{{ route('bkg07', $r['id']) }}" class="num">{{ $r['number'] }}</a></td>
                            <td class="num">{{ $r['date'] }}</td>
                            <td>{{ $r['type'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="muted">لا توجد مناسبات قادمة في الأيام السبعة.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </details>
</div>
