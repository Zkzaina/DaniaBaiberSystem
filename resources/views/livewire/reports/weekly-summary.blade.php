{{-- RPT-05 · الملخص الأسبوعي والشهري (US-080), as the prototype: the filter card (week or month, the period with its arrows,
     the branch), then the sections: sales, bookings by type with the profit and the dues, commissions, the coming events and
     the rating. The numbers come from App\Support\Reports\WeeklySummary. --}}
@php
    use App\Support\Reports\WeeklySummary;
    $isWeek = $report['type'] === WeeklySummary::WEEK;
    $s = $report['sales'];
    $changeClass = fn ($c) => $c === null ? 'muted' : ($c >= 0 ? 'okc' : 'red');
@endphp
<div>
    <div class="ph">
        <h2>الملخص الأسبوعي والشهري</h2>
        <div class="bar">
            <button type="button" class="btn o" data-print wire:click="$toggle('showPrint')">طباعة</button>
            <button type="button" class="btn o" data-export wire:click="export">تصدير إكسل</button>
        </div>
    </div>

    <section class="card rfil" data-filters>
        <div class="row" style="gap:10px;flex-wrap:wrap;align-items:flex-end">
            <div class="seg" role="group" aria-label="النوع" data-type>
                <button type="button" wire:click="setType('{{ WeeklySummary::WEEK }}')" aria-pressed="{{ $isWeek ? 'true' : 'false' }}" data-type-value="{{ WeeklySummary::WEEK }}">أسبوع</button>
                <button type="button" wire:click="setType('{{ WeeklySummary::MONTH }}')" aria-pressed="{{ $isWeek ? 'false' : 'true' }}" data-type-value="{{ WeeklySummary::MONTH }}">شهر</button>
            </div>
            <div class="row" style="gap:4px;align-items:center" data-period>
                <button type="button" class="ib" wire:click="move(-1)" aria-label="السابق" data-prev style="transform:scaleX(-1)"><x-icon name="back" /></button>
                <b class="num" style="min-width:180px;text-align:center" data-period-label>{{ $periodLabel }}</b>
                <button type="button" class="ib" wire:click="move(1)" aria-label="التالي" data-next><x-icon name="back" /></button>
            </div>
            <x-field name="branch" label="الفرع">
                <select id="branch" class="sel" wire:model.live="branch" data-branch>
                    <option value="">الكل</option>
                    @foreach ($branches as $br)
                        <option value="{{ $br->id }}">{{ $br->name }}</option>
                    @endforeach
                </select>
            </x-field>
        </div>
    </section>

    @if ($sheet)
        <x-doc-page :sheet="$sheet" note="الملخص على ورقة A4 عمودي" />
    @endif

    @if ($report['pending'] > 0)
        <div class="banner w" data-w760>{{ msg('W-760', ['العدد' => $report['pending']]) }}</div>
    @endif

    {{-- المبيعات --}}
    <section class="card rsec" data-section="sales">
        <h3>المبيعات</h3>
        <table class="tbl">
            <thead><tr><th>الفرع</th><th>المبيعات</th><th>التغير عن الفترة السابقة</th></tr></thead>
            <tbody>
                @foreach ($s['rows'] as $r)
                    <tr>
                        <td>{{ $r['name'] }}</td>
                        <td class="num"><b>{{ money($r['fils']) }}</b></td>
                        <td class="num"><span class="{{ $changeClass($r['change']) }}" data-change="{{ count($s['rows']) > 1 ? 'branch' : 'sales' }}">{{ WeeklySummary::changeText($r['change']) }}</span></td>
                    </tr>
                @endforeach
                @if (count($s['rows']) > 1)
                    <tr>
                        <td><b>الإجمالي</b></td>
                        <td class="num"><b>{{ money($s['total']) }}</b></td>
                        <td class="num"><span class="{{ $changeClass($s['change']) }}" data-change="sales">{{ WeeklySummary::changeText($s['change']) }}</span></td>
                    </tr>
                @endif
            </tbody>
        </table>
    </section>

    <div class="g2">
        {{-- عدد الحجوزات حسب النوع --}}
        <section class="card rsec" data-section="types">
            <h3>عدد الحجوزات حسب النوع</h3>
            <table class="tbl">
                <tbody>
                    @foreach ($report['types'] as $t)
                        <tr><td>{{ $t['label'] }}</td><td class="num"><b>{{ $t['count'] }}</b></td></tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        {{-- ربح الفترة والمستحق في نهايتها --}}
        <section class="card rsec" data-section="profit">
            <h3>ربح الفترة</h3>
            <p class="big num" data-profit>{{ money($report['profit']) }}</p>
            <h3 style="margin-top:12px">المستحق في نهاية الفترة</h3>
            <table class="tbl">
                <tbody>
                    <tr data-card="open-suppliers"><td>للموردين</td><td class="num"><a href="{{ route('fin02', ['quick' => 'due']) }}" data-open-suppliers>{{ money($report['open']['suppliers']) }}</a></td></tr>
                    <tr data-card="open-payables"><td>للفري لانسرز</td><td class="num"><a href="{{ route('fin02', ['quick' => 'due']) }}" data-open-freelancers>{{ money($report['open']['freelancers']) }}</a></td></tr>
                </tbody>
            </table>
        </section>
    </div>

    {{-- العمولات ونسب الحنة لكل موظفة --}}
    <section class="card rsec" data-section="commissions">
        <h3>العمولات ونسب الحنة</h3>
        <table class="tbl" data-commissions>
            <thead><tr><th>الموظفة</th><th>العمولات</th><th>نسبة الحنة</th></tr></thead>
            <tbody>
                @forelse ($report['commissions']['rows'] as $r)
                    <tr>
                        <td>{{ $r['name'] }}</td>
                        <td class="num">{{ money($r['commission']) }}</td>
                        <td class="num">{{ money($r['henna']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="muted">لا توجد عمولات في هذه الفترة.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <div class="g2">
        {{-- المناسبات القادمة: أول 10 خلال 7 أيام بعد نهاية الفترة --}}
        <section class="card rsec" data-section="upcoming">
            <h3>المناسبات القادمة <span class="small muted">خلال 7 أيام بعد نهاية الفترة</span></h3>
            <p><b class="num" data-card="upcoming">{{ $report['upcoming']['count'] }}</b> حجوزات</p>
            <table class="tbl">
                <tbody>
                    @forelse ($report['upcoming']['rows'] as $r)
                        <tr class="clk">
                            <td><a href="{{ route('bkg07', $r['id']) }}" class="num" dir="ltr">{{ $r['number'] }}</a></td>
                            <td class="num">{{ $r['date'] }}</td>
                            <td>{{ $r['type'] }}</td>
                        </tr>
                    @empty
                        <tr><td class="muted">لا توجد مناسبات قادمة في الأيام السبعة.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        {{-- التقييمات --}}
        <section class="card rsec" data-section="rating">
            <h3>التقييمات</h3>
            <p class="big num" data-card="rating">{{ $report['rating']['average'] ?? '—' }} <span class="small muted">من 5</span></p>
            <p>{{ $report['rating']['count'] }} تقييمات في الفترة</p>
        </section>
    </div>
</div>
