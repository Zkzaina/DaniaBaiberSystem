{{-- RPT-04 · تقرير الإيرادات والمدفوعات (US-079), as the prototype: the filters, six summary cards, then six sections that fold
     (a section is a details element, so it folds on a phone without a script). The numbers come from App\Support\Reports\RevenueReport. --}}
@php
    use App\Support\Money;
@endphp
<div>
    <div class="ph">
        <a class="btn o" href="{{ route('fin01') }}" data-back>الرجوع</a>
        <h2>تقرير الفترة</h2>
    </div>

    <div class="row" style="gap:12px;flex-wrap:wrap;align-items:flex-end" data-filters>
        <x-date name="from" label="من" required wire:model.live="from" />
        <x-date name="to" label="إلى" required wire:model.live="to" />
        <x-field name="branch" label="الفرع">
            <select id="branch" class="sel" wire:model.live="branch" data-branch>
                <option value="">الكل</option>
                @foreach ($branches as $br)
                    <option value="{{ $br->id }}">{{ $br->name }}</option>
                @endforeach
            </select>
        </x-field>
        <x-field name="status" label="حالة القيود">
            <select id="status" class="sel" wire:model.live="status" data-status-filter>
                <option value="confirmed">مؤكد فقط</option>
                <option value="all">يشمل بانتظار التأكيد</option>
            </select>
        </x-field>
    </div>
    <div class="row" style="gap:8px;flex-wrap:wrap;margin:8px 0" data-methods>
        <span class="small">طريقة الدفع:</span>
        @foreach ($methods as $m)
            <label class="chip"><input type="checkbox" wire:model.live="methods" value="{{ $m->value }}" data-method="{{ $m->value }}"> {{ $m->label() }}</label>
        @endforeach
    </div>

    @if ($report === null)
        <p class="muted" data-notready>أدخل الفترة بالشكل الصحيح.</p>
    @else
        <div class="row" style="gap:8px;flex-wrap:wrap;margin:8px 0">
            <button type="button" class="btn o" data-print wire:click="$toggle('showPrint')">طباعة</button>
            <button type="button" class="btn o" data-export wire:click="export">تصدير إكسل</button>
        </div>

        @if ($sheet)
            <x-doc-page :sheet="$sheet" note="تقرير الفترة على ورقة A4 أفقية" />
        @endif

        @if ($report['pendingCount'] > 0 && $status !== 'all')
            <div class="banner w" data-w760>{{ msg('W-760', ['العدد' => $report['pendingCount']]) }}</div>
        @endif

        @php($c = $report['cards'])
        <div data-cards style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;margin:12px 0">
            <div class="card" data-card="received"><div class="small">المقبوض المؤكد</div><b class="num">{{ Money::format($c['received']) }}</b></div>
            <div class="card" data-card="pending"><div class="small">بانتظار التأكيد</div><b class="num">{{ Money::format($c['pending']) }}</b></div>
            <div class="card" data-card="paid"><div class="small">المدفوع</div><b class="num">{{ Money::format($c['paid']) }}</b></div>
            <div class="card" data-card="net"><div class="small">صافي الحركة النقدية</div><b class="num">{{ Money::format($c['net']) }}</b></div>
            <div class="card" data-card="profit"><div class="small">ربح الحجوزات للفترة</div><b class="num">{{ Money::format($c['profit']) }}</b></div>
            <div class="card" data-card="open-payables"><div class="small">المستحقات المفتوحة</div><b class="num">{{ Money::format($c['openPayables']) }}</b></div>
        </div>

        @if ($report['empty'])
            <p data-empty>لا توجد حركات في هذه الفترة.</p>
        @endif

        {{-- 2 · المقبوض حسب النوع --}}
        <details class="card" open data-section="revenue" style="margin-bottom:10px">
            <summary><b>المقبوض حسب النوع</b></summary>
            <div class="scroll" style="padding:0">
                <table class="tbl">
                    <thead><tr><th>النوع</th>@foreach ($report['sections']['revenue']['branches'] as $name)<th>{{ $name }}</th>@endforeach<th>الإجمالي</th></tr></thead>
                    <tbody>
                        @foreach ($report['sections']['revenue']['groups'] as $g)
                            <tr>
                                <td>{{ $g['label'] }}</td>
                                @foreach ($g['cells'] as $cell)
                                    <td class="num">@if ($cell['fils'] > 0)<a href="{{ $cell['url'] }}">{{ money($cell['fils']) }}</a>@else —@endif</td>
                                @endforeach
                                <td class="num"><b>{{ money($g['total']) }}</b></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>

        {{-- 3 · المدفوع حسب النوع --}}
        <details class="card" open data-section="payables" style="margin-bottom:10px">
            <summary><b>المدفوع حسب النوع</b></summary>
            <div class="scroll" style="padding:0">
                <table class="tbl">
                    <thead><tr><th>النوع</th>@foreach ($report['sections']['payables']['branches'] as $name)<th>{{ $name }}</th>@endforeach<th>الإجمالي</th></tr></thead>
                    <tbody>
                        @foreach ($report['sections']['payables']['groups'] as $g)
                            <tr>
                                <td>{{ $g['label'] }}</td>
                                @foreach ($g['cells'] as $cell)
                                    <td class="num">@if ($cell['fils'] > 0)<a href="{{ $cell['url'] }}">{{ money($cell['fils']) }}</a>@else —@endif</td>
                                @endforeach
                                <td class="num"><b>{{ money($g['total']) }}</b></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>

        {{-- 4 · حسب طريقة الدفع --}}
        <details class="card" open data-section="methods" style="margin-bottom:10px">
            <summary><b>حسب طريقة الدفع</b></summary>
            <div class="scroll" style="padding:0">
                <table class="tbl">
                    <thead><tr><th>الطريقة والفرع</th><th>المقبوض</th><th>المدفوع</th><th>الصافي</th></tr></thead>
                    <tbody>
                        @forelse ($report['sections']['methods']['rows'] as $r)
                            <tr>
                                <td>{{ $r['label'] }}</td>
                                <td class="num">{{ money($r['received']['fils']) }}</td>
                                <td class="num">{{ money($r['paid']['fils']) }}</td>
                                <td class="num">{{ money($r['net']['fils']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="muted">لا توجد حركات في هذه الفترة.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </details>

        {{-- 5 · الحركات الملغاة: for information only, not in the numbers above --}}
        <details class="card" data-section="cancelled" style="margin-bottom:10px">
            <summary><b>الحركات الملغاة</b> <span class="small">(للعلم، لا تدخل الأرقام)</span></summary>
            <div class="scroll" style="padding:0">
                <table class="tbl">
                    <thead><tr><th>الفرع</th><th>العدد</th><th>المجموع</th></tr></thead>
                    <tbody>
                        @forelse ($report['sections']['cancelled']['rows'] as $r)
                            <tr>
                                <td>{{ $r['label'] }}</td>
                                <td class="num"><a href="{{ $r['url'] }}">{{ $r['count'] }}</a></td>
                                <td class="num">{{ money($r['fils']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="muted">لا توجد حركات ملغاة في هذه الفترة.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </details>

        {{-- 6 · ربح الحجوزات --}}
        <details class="card" open data-section="profit" style="margin-bottom:10px">
            <summary><b>ربح الحجوزات</b></summary>
            <div class="scroll" style="padding:0">
                <table class="tbl" data-profit>
                    <thead>
                        <tr>
                            <th>رقم الحجز</th><th>التاريخ</th><th>النوع</th><th>السعر النهائي</th><th>الغرامات</th>
                            <th>فري لانسرز</th><th>مدفوعات خارجية</th><th>مخزون خارجي</th><th>منتجات</th>
                            <th>خصم النقاط</th><th>الربح</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($report['sections']['profit']['rows'] as $r)
                            <tr>
                                <td><a href="{{ route('bkg07', $r['id']) }}" class="num">{{ $r['number'] }}</a></td>
                                <td class="num">{{ $r['date'] }}</td>
                                <td>{{ $r['type'] }}</td>
                                <td class="num">{{ money($r['price']) }}</td>
                                <td class="num">{{ money($r['fines']) }}</td>
                                <td class="num">{{ money($r['team']) }}</td>
                                <td class="num">{{ money($r['extpay']) }}</td>
                                <td class="num">{{ money($r['ext']) }}</td>
                                <td class="num">{{ money($r['prod']) }}</td>
                                <td class="num">{{ money($r['points']) }}</td>
                                <td class="num"><b>{{ money($r['profit']) }}</b></td>
                            </tr>
                        @empty
                            <tr><td colspan="11" class="muted">لا توجد حجوزات في هذه الفترة.</td></tr>
                        @endforelse
                    </tbody>
                    @if ($report['sections']['profit']['rows'] !== [])
                        <tfoot>
                            <tr><td colspan="10"><b>الإجمالي</b></td><td class="num"><b>{{ money($report['sections']['profit']['total']) }}</b></td></tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </details>
    @endif
</div>
