{{-- COM-01 · العمولات الشهرية (US-081), as the prototype: the month, the table of staff members, and the details of the
     one tapped (two tabs: العمولات، نسب الحنة). SA and AD see every row and the filters; EM sees her own row only. --}}
<div class="com-page">
    <div class="bar com-bar">
        <div class="com-month">
            <button type="button" class="ib" wire:click="previous" data-prev aria-label="الشهر السابق"><x-icon name="back" /></button>
            <input type="month" class="in" wire:model.live="month" max="{{ $current }}" aria-label="الشهر" data-month-pick>
            <button type="button" class="ib" wire:click="next" data-next aria-label="الشهر التالي" @disabled($month >= $current)><span class="cal-flip"><x-icon name="back" /></span></button>
        </div>

        @unless ($staff)
            <select class="in" wire:model.live="branch" aria-label="الفرع" data-filter-branch>
                <option value="">كل الفروع</option>
                @foreach ($branches as $b)
                    <option value="{{ $b->id }}">{{ $b->name }}</option>
                @endforeach
            </select>
            <label class="com-check"><input type="checkbox" wire:model.live="withInactive" data-inactive> يشمل المعطّلات</label>
            <input type="search" class="in" wire:model.live.debounce.300ms="search" placeholder="بحث باسم الموظفة" aria-label="بحث باسم الموظفة" data-search>
            <button type="button" class="btn o" wire:click="export" data-export>تصدير</button>
        @endunless
    </div>

    @if ($error)
        <div class="banner w" role="alert" data-error>{{ $error }}</div>
    @endif

    <div class="card scroll">
        <table class="tbl" data-table>
            <thead>
                <tr>
                    <th>الموظفة</th>
                    @foreach (['count' => 'حجوزات المناسبة المؤكدة', 'sales' => 'المبيعات', 'commission' => 'العمولة', 'henna' => 'نسب الحنة', 'total' => 'الإجمالي'] as $col => $label)
                        <th aria-sort="{{ $sortBy === $col ? ($sortDir === 'desc' ? 'descending' : 'ascending') : 'none' }}">
                            @unless ($staff)
                                <button type="button" class="com-sort" wire:click="sort('{{ $col }}')" data-sort="{{ $col }}">{{ $label }}@if ($sortBy === $col) <span aria-hidden="true">{{ $sortDir === 'desc' ? '▼' : '▲' }}</span>@endif</button>
                            @else
                                {{ $label }}
                            @endunless
                        </th>
                    @endforeach
                    <th>حالة الكشف</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $r)
                    <tr data-emp="{{ $r['user']->id }}" @class(['on' => $open === $r['user']->id])>
                        <td>
                            <button type="button" class="com-row" wire:click="toggle({{ $r['user']->id }})" aria-expanded="{{ $open === $r['user']->id ? 'true' : 'false' }}">
                                <b>{{ $r['user']->name }}</b>
                                @unless ($r['user']->is_active)<span class="bd">معطّلة</span>@endunless
                            </button>
                        </td>
                        <td class="num" data-count>{{ $r['count'] }}</td>
                        <td class="num" data-sales>{{ money($r['sales']) }}</td>
                        <td class="num" data-commission>{{ money($r['commission']) }}</td>
                        <td class="num" data-henna>{{ money($r['henna']) }}</td>
                        <td class="num" data-total><b>{{ money($r['total']) }}</b></td>
                        <td data-status>{{ $r['status'] }}</td>
                    </tr>
                    @if ($details && $details['user']->id === $r['user']->id)
                        <tr class="detail">
                            <td colspan="7">
                                <a class="btn o" href="{{ route('com02', ['user' => $details['user']->id, 'month' => $month]) }}" data-statement>كشف الراتب</a>
                                <div class="tabs" role="tablist">
                                    <button type="button" role="tab" aria-selected="{{ $tab === 'com' ? 'true' : 'false' }}" wire:click="showTab('com')" data-tab="com">العمولات</button>
                                    <button type="button" role="tab" aria-selected="{{ $tab === 'henna' ? 'true' : 'false' }}" wire:click="showTab('henna')" data-tab="henna">نسب الحنة</button>
                                </div>

                                @if ($tab === 'com')
                                    <div class="scroll">
                                        <table class="tbl" data-lines>
                                            <thead>
                                                <tr><th>رقم الحجز</th><th>تاريخ التأكيد</th><th>تاريخ المناسبة</th><th>السعر النهائي</th><th>النسبة</th><th>العمولة</th></tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($details['lines'] as $line)
                                                    <tr>
                                                        <td>
                                                            @if ($line->booking)
                                                                <a class="num" href="{{ route('bkg07', ['booking' => $line->booking->id]) }}" dir="ltr">{{ $line->booking->number }}</a>
                                                            @else
                                                                —
                                                            @endif
                                                            @if ($line->kind === \App\Enums\CommissionKind::Adjustment)<span class="bd">تسوية</span>@endif
                                                        </td>
                                                        <td class="num">{{ $line->source_date->format('d/m/Y') }}</td>
                                                        <td class="num">{{ $line->booking?->event_date?->format('d/m/Y') ?? '—' }}</td>
                                                        <td class="num">{{ money($line->base_fils) }}</td>
                                                        <td class="num">{{ \App\Support\Settings::formatPercent($line->rate) }}%</td>
                                                        <td class="num">{{ money($line->amount_fils) }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <div class="scroll">
                                        <table class="tbl" data-henna-days>
                                            <thead>
                                                <tr><th>اليوم</th><th>عدد حجوزات رسم الحنة</th><th>المجموع</th><th>النسبة المستحقة</th></tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($details['henna'] as $day)
                                                    <tr>
                                                        <td class="num">{{ \Carbon\CarbonImmutable::parse($day['day'])->format('d/m/Y') }}</td>
                                                        <td class="num">{{ $day['count'] }}</td>
                                                        <td class="num">{{ money($day['total']) }}</td>
                                                        <td class="num">{{ $day['share'] > 0 ? money($day['share']) : 'دون الحد' }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr><td colspan="7" class="muted" data-empty>لا توجد عمولات في هذا الشهر.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
