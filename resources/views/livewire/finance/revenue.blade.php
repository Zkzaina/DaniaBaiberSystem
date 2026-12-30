{{-- FIN-01 · الإيرادات (US-065), as the prototype: buttons, quick chips, totals, a table on a computer, cards on a phone. --}}
@php
    use App\Enums\TransactionStatus;
    use App\Livewire\Finance\RevenuePage;
    use App\Support\AmmanTime;
    use App\Support\RevenueEntries;
    $list = $this->listView();
    $totals = $this->totals();
    $pending = fn ($t) => $t->status === TransactionStatus::Pending;
    $all = $this->allTicked();
@endphp
<div>
    <div class="ph">
        <h2>الإيرادات</h2>
        <div class="bar">
            <a class="btn" href="{{ route('fin03', ['dir' => 'in']) }}" data-new><x-icon name="plus" /> إيراد مستقل</a>
            <x-list.export />
            <x-list.import kind="income" />
            <a class="btn o" href="{{ route('rpt04', array_filter(['from' => $filters['per']['from'] ?? null, 'to' => $filters['per']['to'] ?? null, 'branch' => $filters['br'][0] ?? null])) }}" data-rpt><x-icon name="chart" /> تقرير الفترة</a>
        </div>
    </div>

    <div class="chips qchips" role="group" aria-label="عرض الإيرادات">
        @foreach (RevenuePage::QUICK as $key => $label)
            <button type="button" class="chip" wire:click="setQuick(@js($key))" aria-pressed="{{ $quick === $key ? 'true' : 'false' }}" data-quick="{{ $key }}">{{ $label }}</button>
        @endforeach
    </div>

    <x-list :list="$list" placeholder="رقم الحجز، اسم العميل، البيان" :empty-title="$this->emptyText()">
        <div class="row small" style="gap:16px;flex-wrap:wrap;margin:2px 0 8px" data-totals>
            <span>مجموع المؤكد <b class="num" style="color:var(--ok)" data-total-confirmed>{{ money($totals['confirmed']) }}</b></span>
            <span>مجموع بانتظار التأكيد <b class="num" style="color:var(--warn)" data-total-pending>{{ money($totals['pending']) }}</b></span>
            @if ($selected)
                <span class="grow"></span>
                <button type="button" class="btn sm" data-bulk data-save
                        x-on:click="$wire.selectionSummary().then(([n, sum]) => n && Dania.confirm({ code: 'C-404', title: 'تأكيد المحدد', vars: { 'العدد': n, 'المبلغ': sum }, then: () => $wire.confirmSelected() }))">تأكيد المحدد ({{ count($selected) }})</button>
            @endif
        </div>

        <div class="card scroll only-desk">
            <table class="tbl btbl">
                <thead>
                    <tr>
                        <th>
                            @if ($this->listRows->getCollection()->contains($pending))
                                <input type="checkbox" wire:key="all-{{ $all ? 'on' : 'off' }}" wire:click="togglePage" @checked($all) aria-label="تحديد الكل" data-pick-all>
                            @else
                                <span class="sr">اختيار</span>
                            @endif
                        </th>
                        <x-list.th :list="$list" key="date" label="التاريخ والوقت" sortable />
                        <th>النوع</th>
                        <x-list.th :list="$list" key="amount_fils" label="المبلغ" sortable />
                        <th>الطريقة</th>
                        <th>الصندوق</th>
                        <th>الحجز أو البيان</th>
                        <th>العميل</th>
                        <th>المستلم</th>
                        <th>الحالة</th>
                        <th>من أكّد أو ألغى</th>
                        <th><span class="sr">إجراءات</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->listRows as $t)
                        <tr data-row="{{ $t->id }}" wire:key="r{{ $t->id }}" @class(['strike' => $t->status === TransactionStatus::Cancelled])>
                            <td>@if ($pending($t))<input type="checkbox" value="{{ $t->id }}" wire:model.live="selected" aria-label="اختيار الحركة" data-pick>@endif</td>
                            <td class="num">{{ AmmanTime::dateTime($t->tx_at) }}</td>
                            <td>{{ RevenueEntries::kindLabel($t->kind) }}</td>
                            <td><b class="num">{{ money((int) $t->amount_fils) }}</b></td>
                            <td>{{ $t->method?->label() }}@if ($t->payment?->reference_no)<div class="small muted" dir="ltr">{{ $t->payment->reference_no }}</div>@endif</td>
                            <td>{{ $t->method?->movesBox() ? $t->branch?->name : '—' }}</td>
                            <td class="wrap">@if ($t->booking)<a href="{{ route('bkg07', $t->booking_id) }}" class="num" dir="ltr" style="color:var(--wine);font-weight:600">{{ $t->booking->number }}</a> <span class="small muted">{{ $t->booking->type?->label() }}</span>@else{{ $t->description ?: '—' }}@endif</td>
                            <td>{{ $t->booking?->customer?->name ?? '—' }}</td>
                            <td>{{ $t->creator?->name ?? '—' }}</td>
                            <td><x-badge group="revenue" :status="$t->status->value" /></td>
                            <td data-who>@include('livewire.finance.revenue-who', ['t' => $t])</td>
                            <td class="acts">
                                @if ($pending($t))<button type="button" class="btn sm" data-confirm-tx data-save wire:click="confirm({{ $t->id }})">تأكيد</button>@endif
                                @include('livewire.finance.revenue-menu', ['t' => $t])
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="only-mob">
            @foreach ($this->listCards as $t)
                <article @class(['card bcard', 'strike' => $t->status === TransactionStatus::Cancelled]) data-card="{{ $t->id }}" wire:key="c{{ $t->id }}">
                    <div class="row" style="padding-inline-end:40px;flex-wrap:wrap">
                        @if ($pending($t))<input type="checkbox" value="{{ $t->id }}" wire:model.live="selected" aria-label="اختيار الحركة">@endif
                        <b class="num">{{ money((int) $t->amount_fils) }}</b><span>{{ RevenueEntries::kindLabel($t->kind) }}</span><span class="grow"></span><x-badge group="revenue" :status="$t->status->value" />
                    </div>
                    <div class="small">{{ AmmanTime::dateTime($t->tx_at) }} · {{ $t->method?->label() }}@if ($t->method?->movesBox()) · {{ $t->branch?->name }}@endif</div>
                    <div class="small">@if ($t->booking)<a href="{{ route('bkg07', $t->booking_id) }}" class="num" dir="ltr" style="color:var(--wine);font-weight:600">{{ $t->booking->number }}</a> · {{ $t->booking->customer?->name ?? '—' }}@else{{ $t->description ?: '—' }}@endif</div>
                    <div class="small muted">المستلم: {{ $t->creator?->name ?? '—' }}@if ($t->status === TransactionStatus::Cancelled) · سبب الإلغاء: {{ $t->cancel_reason }}@endif</div>
                    @if ($pending($t))<div style="margin-top:6px"><button type="button" class="btn sm" data-save wire:click="confirm({{ $t->id }})">تأكيد</button></div>@endif
                    <div class="card-acts">@include('livewire.finance.revenue-menu', ['t' => $t])</div>
                </article>
            @endforeach
        </div>
    </x-list>
</div>
