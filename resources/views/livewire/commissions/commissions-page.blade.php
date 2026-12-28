{{-- COM-01 · العمولات الشهرية (US-081), as the prototype: the month, the table of staff members, and the details of the
     one tapped (two tabs: العمولات، نسب الحنة). SA and AD see every row and the filters; EM sees her own row only. --}}
<div class="com-page">
    <div class="ph" style="margin-bottom:0">
        <h2>{{ $staff ? 'عمولتي' : 'العمولات الشهرية' }}</h2>
        <div class="bar">
            <div class="row" style="gap:4px">
                <button type="button" class="ib" wire:click="previous" data-prev aria-label="الشهر السابق"><x-icon name="back" /></button>
                <b style="min-width:150px;text-align:center;font-size:17px" data-month-title>{{ $monthTitle }}</b>
                <button type="button" class="ib" wire:click="next" data-next aria-label="الشهر التالي" @disabled($month >= $current)><span class="cal-flip"><x-icon name="back" /></span></button>
            </div>
            @unless ($staff)
                <button type="button" class="btn o" wire:click="export" data-export><x-icon name="dl" /> تصدير</button>
            @endunless
        </div>
    </div>

    @unless ($staff)
        <div class="ftop" style="margin-bottom:0">
            <div class="sbox" style="min-width:200px">
                <x-icon name="search" />
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="اسم الموظفة" aria-label="بحث باسم الموظفة" data-search>
            </div>
            <div class="f">
                <label for="com-branch">الفرع التعريفي</label>
                <select id="com-branch" class="in" wire:model.live="branch" data-filter-branch>
                    <option value="">الكل</option>
                    @foreach ($branches as $b)
                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <label class="check"><input type="checkbox" wire:model.live="withInactive" data-inactive> يشمل المعطّلات</label>
        </div>
    @endunless

    @if ($error)
        <div class="banner w" role="alert" data-error>{{ $error }}</div>
    @endif

    <div class="card scroll" style="position:relative">
        <table class="tbl btbl" data-table>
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
                    <th><span class="sr">كشف الراتب</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $r)
                    <tr data-emp="{{ $r['user']->id }}" x-on:click="if (! $event.target.closest('button,a')) $wire.toggle({{ $r['user']->id }})" @class(['on' => $open === $r['user']->id])>
                        <td>
                            <button type="button" class="com-row" wire:click="toggle({{ $r['user']->id }})" aria-expanded="{{ $open === $r['user']->id ? 'true' : 'false' }}">
                                <b>{{ $r['user']->name }}</b>
                                @unless ($r['user']->is_active)<span class="bd st-draft">معطّلة</span>@endunless
                            </button>
                        </td>
                        <td class="num" data-count>{{ $r['count'] }}</td>
                        <td class="num" data-sales>{{ money($r['sales']) }}</td>
                        <td class="num" data-commission>{{ money($r['commission']) }}</td>
                        <td class="num" data-henna>{{ money($r['henna']) }}</td>
                        <td class="num" data-total><b>{{ money($r['total']) }}</b></td>
                        <td data-status><span @class(['bd', 'st-ok' => $r['status'] === $paidLabel, 'st-pending' => $r['status'] !== $paidLabel])>{{ $r['status'] }}</span></td>
                        <td><a class="btn sm o" href="{{ route('com02', ['user' => $r['user']->id, 'month' => $month]) }}" data-statement>كشف الراتب</a></td>
                    </tr>
                    @if ($details && $details['user']->id === $r['user']->id)
                        <tr class="detail">
                            <td colspan="8" style="background:#fffaf2;cursor:default">
                                <div class="tabs" role="tablist" style="margin-bottom:6px">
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
                                                                <a class="num" href="{{ route('bkg07', ['booking' => $line->booking->id]) }}" dir="ltr" style="color:var(--wine)">{{ $line->booking->number }}</a>
                                                            @else
                                                                —
                                                            @endif
                                                            @if ($line->kind === \App\Enums\CommissionKind::Adjustment)<span class="bd tg-price">تسوية</span>@endif
                                                        </td>
                                                        <td class="num">{{ $line->source_date->format('d/m/Y') }}</td>
                                                        <td class="num">{{ $line->booking?->event_date?->format('d/m/Y') ?? '—' }}</td>
                                                        <td class="num">{{ money($line->base_fils) }}</td>
                                                        <td class="num">{{ \App\Support\Settings::formatPercent($line->rate) }}%</td>
                                                        <td class="num"><b>{{ money($line->amount_fils) }}</b></td>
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
                                                        <td class="num">{{ \App\Support\AmmanTime::dayLabel(\Carbon\CarbonImmutable::parse($day['day'], \App\Support\AmmanTime::ZONE)) }}</td>
                                                        <td class="num">{{ $day['count'] }}</td>
                                                        <td class="num">{{ money($day['total']) }}</td>
                                                        <td class="num">@if ($day['share'] > 0)<b>{{ money($day['share']) }}</b>@else<span class="muted">دون الحد</span>@endif</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    <p class="hint">النسبة {{ $hennaRate }}% من كامل مجموع اليوم إذا بلغ {{ $hennaMin }} د.أ فأكثر.</p>
                                @endif
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr><td colspan="8" class="muted" data-empty>لا توجد عمولات في هذا الشهر.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="hint">العمولة {{ $rate }}% من السعر النهائي لحجوزات المناسبة التي ثبّتتها الموظفة، في شهر تأكيدها. انقري على صف لعرض التفاصيل.</p>
</div>
