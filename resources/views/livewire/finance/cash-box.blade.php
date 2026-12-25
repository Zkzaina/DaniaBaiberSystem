{{-- FIN-04 · الصندوق اليومي والتسكير (US-068), as the prototype: two tabs. «اليوم»: the box and the day, the summary per
     method, «مراجعة المعلّق», «تسكير اليوم» (C-401), «إعادة فتح اليوم» (SA and AD only, C-402), «طباعة الملخص» (CMP-12),
     and the day's movements. «سجل التسكير»: the closed days with their filters. --}}
@php
    use App\Enums\TransactionDirection;
    use App\Enums\TransactionStatus;
    use App\Support\CashBox;
    use App\Support\Money;
    use App\Support\RevenueEntries;
    use App\Support\AmmanTime;
    $methods = CashBox::methods();
@endphp
<div>
    <div class="ph">
        <h2>الصندوق اليومي والتسكير</h2>
    </div>

    <div class="chips" role="tablist" aria-label="الصندوق اليومي">
        <button type="button" class="chip" role="tab" wire:click="setTab('today')" aria-selected="{{ $tab === 'today' ? 'true' : 'false' }}" data-tab="today">اليوم</button>
        <button type="button" class="chip" role="tab" wire:click="setTab('log')" aria-selected="{{ $tab === 'log' ? 'true' : 'false' }}" data-tab="log">سجل التسكير</button>
    </div>

    @if ($tab === 'today')
        <div class="row" style="gap:12px;flex-wrap:wrap;align-items:flex-end">
            <x-field name="branch" label="الفرع" required>
                <select id="branch" class="sel" wire:model.live="branch" data-box>
                    @foreach ($branches as $br)
                        <option value="{{ $br->id }}">{{ $br->name }}</option>
                    @endforeach
                </select>
            </x-field>
            <x-date name="day" label="التاريخ" required wire:model.live="day" />
        </div>

        @if (! $ready)
            <p class="muted" data-notready>أدخل الفرع والتاريخ بالشكل الصحيح.</p>
        @else
            <p data-status class="small" style="margin:8px 0">
                @if ($closed)
                    @if ($row->reclosed_at)
                        <b>مسكّر</b> بواسطة {{ $row->reclosedBy?->name }} في {{ AmmanTime::dateTime($row->reclosed_at) }}
                    @else
                        <b>مسكّر</b> بواسطة {{ $row->closer?->name }} في {{ AmmanTime::dateTime($row->closed_at) }}
                    @endif
                @else
                    <b>مفتوح</b>
                @endif
            </p>

            <div class="card scroll" style="padding:0">
                <table class="tbl" data-summary>
                    <thead>
                        <tr>
                            <th>الطريقة</th>
                            <th>المقبوض المؤكد</th>
                            <th>بانتظار التأكيد</th>
                            <th>المدفوع</th>
                            <th>الصافي</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($methods as $m)
                            @php($r = $summary['rows'][$m->value])
                            <tr data-method="{{ $m->value }}">
                                <td>{{ $m->label() }}</td>
                                <td class="num">{{ money($r['in']) }}</td>
                                <td class="num">{{ money($r['pending']) }}</td>
                                <td class="num">{{ money($r['out']) }}</td>
                                <td class="num"><b>{{ money($r['net']) }}</b></td>
                            </tr>
                        @endforeach
                        <tr data-total>
                            <td><b>المجموع</b></td>
                            <td class="num"><b>{{ money($summary['total']['in']) }}</b></td>
                            <td class="num"><b>{{ money($summary['total']['pending']) }}</b></td>
                            <td class="num"><b>{{ money($summary['total']['out']) }}</b></td>
                            <td class="num"><b>{{ money($summary['total']['net']) }}</b></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="row" style="gap:8px;flex-wrap:wrap;margin:12px 0">
                @if ($pending > 0)
                    <a class="btn o" data-review href="{{ route('fin01', ['from' => $dayIso, 'to' => $dayIso, 'branch' => $branch, 'status' => 'pending']) }}">مراجعة المعلّق ({{ $pending }})</a>
                @endif
                @if ($canClose)
                    <button type="button" class="btn" data-close-day
                            x-on:click="Dania.confirm({ code: 'C-401', title: 'تسكير اليوم', danger: true, vars: { 'الفرع': @js(CashBox::branchName((int) $branch)), 'التاريخ': @js($day) }, then: () => $wire.closeDay() })">تسكير اليوم</button>
                @endif
                @if ($canReopen)
                    <button type="button" class="btn o" data-reopen-day
                            x-on:click="Dania.confirm({ code: 'C-402', title: 'إعادة فتح اليوم', danger: true, reason: true, vars: { 'الفرع': @js(CashBox::branchName((int) $branch)), 'التاريخ': @js($day) }, then: reason => $wire.reopenDay(reason) })">إعادة فتح اليوم</button>
                @endif
                <button type="button" class="btn o" data-print wire:click="$toggle('showPrint')">طباعة الملخص</button>
            </div>

            @if ($sheet)
                <x-doc-page :sheet="$sheet" note="ملخص الصندوق على ورقة A4" />
            @endif

            <h3 style="margin:16px 0 8px">حركات اليوم</h3>
            @if ($movements->isEmpty())
                <p class="muted" data-empty>لا توجد حركات لهذا الصندوق في هذا اليوم.</p>
            @else
                <div class="card scroll" style="padding:0">
                    <table class="tbl" data-movements>
                        <thead>
                            <tr>
                                <th>الوقت</th>
                                <th>داخل أو خارج</th>
                                <th>النوع</th>
                                <th>المبلغ</th>
                                <th>الطريقة</th>
                                <th>الحجز أو البيان</th>
                                <th>الحالة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($movements as $t)
                                @php($in = $t->direction === TransactionDirection::In)
                                <tr wire:key="m{{ $t->id }}" data-movement="{{ $t->id }}">
                                    <td class="num">{{ AmmanTime::time($t->tx_at->format('H:i')) }}</td>
                                    <td>{{ $in ? 'داخل' : 'خارج' }}</td>
                                    <td>{{ $in ? RevenueEntries::kindLabel($t->kind) : 'دفعة مستحق' }}</td>
                                    <td class="num">{{ money((int) $t->amount_fils) }}</td>
                                    <td>{{ $t->method->label() }}</td>
                                    <td>
                                        <a href="{{ route($in ? 'fin01' : 'fin02') }}">{{ $t->booking?->number ?? $t->payable?->description ?? $t->description ?? '—' }}</a>
                                    </td>
                                    <td><x-badge group="revenue" :status="$t->status->value" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endif
    @else
        <div class="row" style="gap:12px;flex-wrap:wrap;align-items:flex-end">
            <x-field name="logBranch" label="الفرع">
                <select id="logBranch" class="sel" wire:model.live="logBranch" data-log-branch>
                    <option value="">الكل</option>
                    @foreach ($branches as $br)
                        <option value="{{ $br->id }}">{{ $br->name }}</option>
                    @endforeach
                </select>
            </x-field>
            <x-date name="logFrom" label="من" wire:model.live="logFrom" />
            <x-date name="logTo" label="إلى" wire:model.live="logTo" />
        </div>

        @if ($logRows->isEmpty())
            <p class="muted" style="margin-top:12px" data-empty>لا توجد نتائج مطابقة.</p>
        @else
            <div class="card scroll" style="padding:0;margin-top:12px">
                <table class="tbl" data-log>
                    <thead>
                        <tr>
                            <th>التاريخ</th>
                            <th>الفرع</th>
                            <th>المقبوض</th>
                            <th>المدفوع</th>
                            <th>الصافي</th>
                            <th>من سكّر ومتى</th>
                            <th>من أعاد الفتح ومتى ولماذا</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logRows as $log)
                            @php($tot = $log->totals['total'] ?? null)
                            <tr wire:key="l{{ $log->id }}" data-log-row="{{ $log->id }}">
                                <td class="num">{{ AmmanTime::date($log->closing_date) }} <span class="small">{{ $log->isClosedDay() ? 'مسكّر' : 'مفتوح' }}</span></td>
                                <td>{{ $log->branch?->name }}</td>
                                <td class="num">{{ $tot ? money($tot['in']) : '—' }}</td>
                                <td class="num">{{ $tot ? money($tot['out']) : '—' }}</td>
                                <td class="num">{{ $tot ? money($tot['net']) : '—' }}</td>
                                <td>
                                    {{ $log->closer?->name }} · {{ AmmanTime::dateTime($log->closed_at) }}
                                    @if ($log->reclosed_at)
                                        <div class="small">أُعيد تسكيره: {{ $log->reclosedBy?->name }} · {{ AmmanTime::dateTime($log->reclosed_at) }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if ($log->reopened_at)
                                        {{ $log->reopener?->name }} · {{ AmmanTime::dateTime($log->reopened_at) }}
                                        <div class="small">{{ $log->reopen_reason }}</div>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @endif
</div>
