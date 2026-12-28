{{-- RPT-04 · الإيرادات والمدفوعات (US-079), as the prototype: the filter card (period, branch, «حالة القيود» as a switch,
     the payment methods), six figures, then five sections that fold. The numbers come from App\Support\Reports\RevenueReport. --}}
@php
    use App\Enums\PaymentMethod;
    use App\Support\Money;

    // the rows of section 4 keyed by method and branch; the branches shown follow the filter
    $methodRows = $report ? collect($report['sections']['methods']['rows'])->keyBy(fn ($r) => $r['method'].'|'.$r['branch_id']) : collect();
    $shownBranches = $branch === '' ? $branches : $branches->where('id', (int) $branch)->values();
    $boxMethods = [PaymentMethod::Cash, PaymentMethod::Cliq, PaymentMethod::Bank];
    $outsideMethods = [PaymentMethod::FromSecurity, PaymentMethod::CustomerCredit, PaymentMethod::LoyaltyPoints];
    $outsideTotal = fn (PaymentMethod $m) => $shownBranches->sum(fn ($br) => $methodRows[$m->value.'|'.$br->id]['received']['fils'] ?? 0);
@endphp
<div>
    <div class="ph">
        <a class="btn o" href="{{ route('fin01') }}" data-back>الرجوع</a>
        <h2>الإيرادات والمدفوعات</h2>
        @if ($report !== null)
            <div class="bar">
                <button type="button" class="btn o" data-print wire:click="$toggle('showPrint')">طباعة</button>
                <button type="button" class="btn o" data-export wire:click="export">تصدير إكسل</button>
            </div>
        @endif
    </div>

    <section class="card rfil" data-filters>
        <div class="g2">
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
            <div class="f">
                <div class="lbl">حالة القيود</div>
                <div class="seg" role="group" aria-label="حالة القيود" data-status-filter>
                    <button type="button" wire:click="$set('status', 'confirmed')" aria-pressed="{{ $status === 'confirmed' ? 'true' : 'false' }}" data-status="confirmed">مؤكد فقط</button>
                    <button type="button" wire:click="$set('status', 'all')" aria-pressed="{{ $status === 'all' ? 'true' : 'false' }}" data-status="all">يشمل بانتظار التأكيد</button>
                </div>
            </div>
        </div>
        <div class="f">
            <div class="lbl">طريقة الدفع</div>
            <div class="chips" data-methods>
                @foreach ($allMethods as $m)
                    <label class="chip"><input type="checkbox" wire:model.live="methods" value="{{ $m->value }}" data-method="{{ $m->value }}"> {{ $m->label() }}</label>
                @endforeach
            </div>
        </div>
    </section>

    @if ($report === null)
        <p class="muted" data-notready>أدخل الفترة بالشكل الصحيح.</p>
    @else
        @if ($sheet)
            <x-doc-page :sheet="$sheet" note="تقرير الفترة على ورقة A4 أفقية" />
        @endif

        @if ($report['pendingCount'] > 0 && $status !== 'all')
            <div class="banner w" data-w760>{{ msg('W-760', ['العدد' => $report['pendingCount']]) }}</div>
        @endif

        @php($c = $report['cards'])
        <div class="kpis" data-cards>
            <div class="kpi" data-card="received"><small>المقبوض المؤكد</small><b class="num">{{ Money::format($c['received']) }}</b></div>
            <div class="kpi" data-card="pending"><small>بانتظار التأكيد</small><b class="num">{{ Money::format($c['pending']) }}</b></div>
            <div class="kpi" data-card="paid"><small>المدفوع</small><b class="num">{{ Money::format($c['paid']) }}</b></div>
            <div class="kpi" data-card="net"><small>صافي الحركة النقدية</small><b class="num">{{ Money::format($c['net']) }}</b></div>
            <div class="kpi" data-card="profit"><small>ربح الحجوزات للفترة</small><b class="num">{{ Money::format($c['profit']) }}</b></div>
            <div class="kpi" data-card="open-payables"><small>المستحقات المفتوحة</small><b class="num">{{ Money::format($c['openPayables']) }}</b></div>
        </div>

        @if ($report['empty'])
            <div class="state"><p class="muted" data-empty>لا توجد حركات في هذه الفترة.</p></div>
        @else
            {{-- المقبوض حسب النوع --}}
            <details class="card rsec" open data-section="revenue">
                <summary class="rsh">المقبوض حسب النوع<span class="mk" aria-hidden="true"></span></summary>
                <div class="rsb"><div class="scroll" style="padding:0">
                    <table class="tbl">
                        <thead><tr><th>النوع</th>@foreach ($report['sections']['revenue']['branches'] as $name)<th>{{ $name }}</th>@endforeach<th>الإجمالي</th></tr></thead>
                        <tbody>
                            @foreach ($report['sections']['revenue']['groups'] as $g)
                                <tr>
                                    <td>{{ $g['label'] }}</td>
                                    @foreach ($g['cells'] as $cell)
                                        <td class="num">@if ($cell['fils'] > 0)<a href="{{ $cell['url'] }}">{{ money($cell['fils']) }}</a>@else <span class="muted">0</span>@endif</td>
                                    @endforeach
                                    <td class="num"><b>{{ money($g['total']) }}</b></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div></div>
            </details>

            {{-- المدفوع حسب النوع --}}
            <details class="card rsec" open data-section="payables">
                <summary class="rsh">المدفوع حسب النوع<span class="mk" aria-hidden="true"></span></summary>
                <div class="rsb"><div class="scroll" style="padding:0">
                    <table class="tbl">
                        <thead><tr><th>النوع</th>@foreach ($report['sections']['payables']['branches'] as $name)<th>{{ $name }}</th>@endforeach<th>الإجمالي</th></tr></thead>
                        <tbody>
                            @foreach ($report['sections']['payables']['groups'] as $g)
                                <tr>
                                    <td>{{ $g['label'] }}</td>
                                    @foreach ($g['cells'] as $cell)
                                        <td class="num">@if ($cell['fils'] > 0)<a href="{{ $cell['url'] }}">{{ money($cell['fils']) }}</a>@else <span class="muted">0</span>@endif</td>
                                    @endforeach
                                    <td class="num"><b>{{ money($g['total']) }}</b></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div></div>
            </details>

            {{-- حسب طريقة الدفع: the box methods per branch (received, paid, net), then the three that stay out of the boxes --}}
            <details class="card rsec" open data-section="methods">
                <summary class="rsh">حسب طريقة الدفع<span class="mk" aria-hidden="true"></span></summary>
                <div class="rsb"><div class="scroll" style="padding:0">
                    <table class="tbl">
                        <thead>
                            <tr><th>الطريقة</th>@foreach ($shownBranches as $br)<th colspan="3">{{ $br->name }}</th>@endforeach</tr>
                            <tr><th></th>@foreach ($shownBranches as $br)<th>المقبوض</th><th>المدفوع</th><th>الصافي</th>@endforeach</tr>
                        </thead>
                        <tbody>
                            @foreach ($boxMethods as $m)
                                <tr>
                                    <td>{{ $m->label() }}</td>
                                    @foreach ($shownBranches as $br)
                                        @php($r = $methodRows[$m->value.'|'.$br->id] ?? null)
                                        <td class="num">@if ($r && $r['received']['fils'] > 0)<a href="{{ $r['received']['url'] }}">{{ money($r['received']['fils']) }}</a>@else <span class="muted">0</span>@endif</td>
                                        <td class="num">@if ($r && $r['paid']['fils'] > 0)<a href="{{ $r['paid']['url'] }}">{{ money($r['paid']['fils']) }}</a>@else <span class="muted">0</span>@endif</td>
                                        <td class="num"><b>{{ money($r['net']['fils'] ?? 0) }}</b></td>
                                    @endforeach
                                </tr>
                            @endforeach
                            @foreach ($outsideMethods as $m)
                                <tr>
                                    <td>{{ $m->label() }} <span class="small muted">(لا تدخل الصندوق)</span></td>
                                    <td colspan="{{ max(1, $shownBranches->count() * 3) }}" class="num">{{ money($outsideTotal($m)) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div></div>
            </details>

            {{-- الحركات الملغاة: for information only, not in the numbers above --}}
            <details class="card rsec" data-section="cancelled">
                <summary class="rsh">الحركات الملغاة<span class="mk" aria-hidden="true"></span></summary>
                <div class="rsb">
                    @php($cancelled = collect($report['sections']['cancelled']['rows']))
                    <p>{{ $cancelled->sum('count') }} حركات ملغاة بمجموع <b class="num">{{ money($cancelled->sum('fils')) }}</b> <span class="small muted">للعلم، لا تدخل الأرقام.</span></p>
                </div>
            </details>

            {{-- ربح الحجوزات --}}
            <details class="card rsec" open data-section="profit">
                <summary class="rsh">ربح الحجوزات<span class="mk" aria-hidden="true"></span></summary>
                <div class="rsb"><div class="scroll" style="padding:0">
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
                                <tr class="clk">
                                    <td><a href="{{ route('bkg07', $r['id']) }}" class="num" dir="ltr">{{ $r['number'] }}</a></td>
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
                                <tr><th colspan="10">الإجمالي</th><th class="num">{{ money($report['sections']['profit']['total']) }}</th></tr>
                            </tfoot>
                        @endif
                    </table>
                </div></div>
            </details>

            <p class="small muted">التأمين لا يدخل الربح، ويظهر في المقبوض والصندوق.</p>
        @endif
    @endif
</div>
