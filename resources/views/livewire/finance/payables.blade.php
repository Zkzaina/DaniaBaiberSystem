{{-- FIN-02 · المدفوعات (US-066), as the prototype: buttons, quick chips, totals, a table on a computer, cards on a phone,
     and the «تسجيل الدفع» window (a sheet on a phone) for one payable or for «دفع المحدد». --}}
@php
    use App\Enums\PayableStatus;
    use App\Enums\PayableType;
    use App\Livewire\Finance\PayablesPage;
    use App\Support\Money;
    $list = $this->listView();
    $totals = $this->totals();

    // the row's actions, the same for the table and the cards
    $canPay = fn ($p) => $p->status === PayableStatus::Due;
    $canCancelPayment = fn ($p) => $p->status !== PayableStatus::Cancelled && $p->transactions->isNotEmpty();
    $canCancelPayable = fn ($p) => $p->status === PayableStatus::Due && (int) $p->paid_fils === 0 && $p->type !== PayableType::Purchase;
@endphp
<div>
    <div class="ph">
        <h2>المدفوعات</h2>
        <div class="bar">
            <a class="btn" href="{{ route('fin03', ['dir' => 'out']) }}" data-new><x-icon name="plus" /> مصروف مستقل</a>
            <x-list.export />
            @if ($selected)
                <button type="button" class="btn" data-bulk wire:click="openBulk"><x-icon name="money" /> دفع المحدد</button>
            @endif
        </div>
    </div>

    <div class="chips qchips" role="group" aria-label="عرض المدفوعات">
        @foreach (PayablesPage::QUICK as $key => $label)
            <button type="button" class="chip" wire:click="setQuick(@js($key))" aria-pressed="{{ $quick === $key ? 'true' : 'false' }}" data-quick="{{ $key }}">{{ $label }}</button>
        @endforeach
    </div>

    <x-list :list="$list" placeholder="اسم الجهة، رقم الحجز، البيان" :empty-title="$this->emptyText()">
        <div class="row small" style="gap:16px;flex-wrap:wrap;margin:2px 0 8px" data-totals>
            <span>المتبقي المستحق <b class="num" style="color:var(--warn)" data-total-remaining>{{ money($totals['remaining']) }}</b></span>
            <span>المدفوع في الفلتر <b class="num" style="color:var(--ok)" data-total-paid>{{ money($totals['paid']) }}</b></span>
        </div>

        <div class="card scroll only-desk">
            <table class="tbl btbl">
                <thead>
                    <tr>
                        <th><span class="sr">اختيار</span></th>
                        <x-list.th :list="$list" key="due_date" label="تاريخ الاستحقاق" sortable />
                        <th>الجهة</th>
                        <th>النوع</th>
                        <th>الحجز أو البيان</th>
                        <x-list.th :list="$list" key="amount_fils" label="المبلغ" sortable />
                        <th>المدفوع</th>
                        <x-list.th :list="$list" key="remaining" label="المتبقي" sortable />
                        <th>الحالة</th>
                        <th>آخر دفع</th>
                        <th><span class="sr">إجراءات</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->listRows as $p)
                        <tr data-row="{{ $p->id }}" wire:key="p{{ $p->id }}" @class(['strike' => $p->status === PayableStatus::Cancelled])>
                            <td>@if ($canPay($p))<input type="checkbox" value="{{ $p->id }}" wire:model.live="selected" aria-label="اختيار المستحق" data-pick>@endif</td>
                            <td class="num">{{ \App\Support\AmmanTime::date($p->due_date) }}</td>
                            <td>{{ PayablesPage::party($p) ?? '—' }}</td>
                            <td>{{ $p->type->label() }}</td>
                            <td class="wrap">@if ($p->booking)<a href="{{ route('bkg07', $p->booking_id) }}" class="num" dir="ltr" style="color:var(--wine);font-weight:600">{{ $p->booking->number }}</a>@else{{ $p->description ?? '—' }}@endif</td>
                            <td><b class="num">{{ money((int) $p->amount_fils) }}</b></td>
                            <td class="num">{{ money((int) $p->paid_fils) }}</td>
                            <td class="num"><b>{{ money($p->remainingFils()) }}</b></td>
                            <td>
                                <x-badge group="payable" :status="$p->status->value" />
                                @if ($p->status === PayableStatus::Cancelled)<div class="small muted" data-who>{{ $p->canceller?->name }} · {{ \App\Support\AmmanTime::dateTime($p->cancelled_at) }}</div>@endif
                                @if ($p->status === PayableStatus::Due && (int) $p->paid_fils > 0)
                                    <span class="bd st-pending" data-partial>مدفوع جزئياً</span>
                                @endif
                            </td>
                            <td class="small">{{ PayablesPage::lastPayment($p) ?? '—' }}</td>
                            <td class="acts">
                                @if ($canPay($p))<button type="button" class="btn sm" data-pay wire:click="openPay({{ $p->id }})">تسجيل الدفع</button>@endif
                                @if ($canCancelPayment($p))
                                    <button type="button" class="btn sm o" data-cancel-pay
                                            x-on:click="Dania.confirm({ code: @js($p->paid_directly ? 'C-403' : 'C-405'), title: @js($p->paid_directly ? 'إلغاء الحركة' : 'إلغاء الدفع'), danger: true, reason: true, vars: { 'المبلغ': @js(Money::number((int) $p->paid_fils)) }, then: reason => $wire.cancelPayment({{ $p->id }}, reason) })">{{ $p->paid_directly ? 'إلغاء الحركة' : 'إلغاء الدفع' }}</button>
                                @endif
                                @if ($canCancelPayable($p))
                                    <button type="button" class="btn sm o" data-cancel-payable
                                            x-on:click="Dania.confirm({ code: 'C-406', title: 'إلغاء المستحق', danger: true, reason: true, vars: { 'المبلغ': @js(Money::number($p->remainingFils())) }, then: reason => $wire.cancelPayable({{ $p->id }}, reason) })">إلغاء المستحق</button>
                                @endif
                                @if (PayablesPage::partyUrl($p))<a class="btn sm o" href="{{ PayablesPage::partyUrl($p) }}" data-open-party>فتح الجهة</a>@endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="only-mob">
            @foreach ($this->listCards as $p)
                <article @class(['card bcard', 'strike' => $p->status === PayableStatus::Cancelled]) data-card="{{ $p->id }}" wire:key="c{{ $p->id }}">
                    <div class="row" style="padding-inline-end:40px;flex-wrap:wrap">
                        @if ($canPay($p))<input type="checkbox" value="{{ $p->id }}" wire:model.live="selected" aria-label="اختيار المستحق">@endif
                        <b class="num">{{ money($p->remainingFils()) }}</b><span>{{ PayablesPage::party($p) ?? $p->type->label() }}</span><span class="grow"></span>
                        <x-badge group="payable" :status="$p->status->value" />
                    </div>
                    <div class="small">تاريخ الاستحقاق: <span class="num">{{ \App\Support\AmmanTime::date($p->due_date) }}</span> · {{ $p->type->label() }}</div>
                    <div class="small">المبلغ <span class="num">{{ money((int) $p->amount_fils) }}</span> · المدفوع <span class="num">{{ money((int) $p->paid_fils) }}</span></div>
                    @if ($p->status === PayableStatus::Cancelled)
                        <div class="small muted">{{ $p->canceller?->name }} · سبب الإلغاء: {{ $p->cancel_reason }}</div>
                    @elseif (PayablesPage::lastPayment($p))
                        <div class="small muted">آخر دفع: {{ PayablesPage::lastPayment($p) }}</div>
                    @endif
                    <div class="card-acts" style="margin-top:6px;display:flex;flex-wrap:wrap;gap:6px">
                        @if ($canPay($p))<button type="button" class="btn sm" data-pay wire:click="openPay({{ $p->id }})">تسجيل الدفع</button>@endif
                        @if ($canCancelPayment($p))
                            <button type="button" class="btn sm o" data-cancel-pay
                                    x-on:click="Dania.confirm({ code: @js($p->paid_directly ? 'C-403' : 'C-405'), title: @js($p->paid_directly ? 'إلغاء الحركة' : 'إلغاء الدفع'), danger: true, reason: true, vars: { 'المبلغ': @js(Money::number((int) $p->paid_fils)) }, then: reason => $wire.cancelPayment({{ $p->id }}, reason) })">{{ $p->paid_directly ? 'إلغاء الحركة' : 'إلغاء الدفع' }}</button>
                        @endif
                        @if ($canCancelPayable($p))
                            <button type="button" class="btn sm o" data-cancel-payable
                                    x-on:click="Dania.confirm({ code: 'C-406', title: 'إلغاء المستحق', danger: true, reason: true, vars: { 'المبلغ': @js(Money::number($p->remainingFils())) }, then: reason => $wire.cancelPayable({{ $p->id }}, reason) })">إلغاء المستحق</button>
                        @endif
                        @if ($p->booking_id)<a class="btn sm o" href="{{ route('bkg07', $p->booking_id) }}" data-open-bk>فتح الحجز</a>@endif
                        @if (PayablesPage::partyUrl($p))<a class="btn sm o" href="{{ PayablesPage::partyUrl($p) }}" data-open-party>فتح الجهة</a>@endif
                    </div>
                </article>
            @endforeach
        </div>
    </x-list>

    @include('livewire.finance.pay-window')
</div>
