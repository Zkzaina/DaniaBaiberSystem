{{-- FRL-03 · ملف الفري لانسر وكشفه (US-022), as the prototype: header card, figures, tabs. «الكشف» is a table on a computer
     and cards on a phone, with the payment window of FIN-02 and the print preview (CMP-12). --}}
@php
    use App\Enums\ConfirmationStatus;
    use App\Enums\PayableStatus;
    use App\Livewire\Freelancers\FreelancerPage;
    use App\Support\AmmanTime;
@endphp
<div>
    @if (! $freelancer)
        <x-state kind="notfound" />
    @else
        <section class="card hc" data-freelancer-head>
            <div class="tl">
                <b>{{ $freelancer->name }}</b>
                @if ($freelancer->is_active)<span class="bd st-ok" data-active>نشط</span>@else<span class="bd st-draft" data-inactive>غير نشط</span>@endif
                <span class="grow"></span>
                <button type="button" class="btn sm o" data-edit x-data x-on:click="Livewire.dispatch('open-freelancer-form', { id: {{ $freelancer->id }} })"><x-icon name="doc" /> تعديل</button>
                @if ($freelancer->is_active)
                    <button type="button" class="btn sm o" data-disable x-data
                            x-on:click="Dania.confirm({ code: 'C-351', title: 'تعطيل', vars: { 'الاسم': @js($freelancer->name), 'العدد': {{ $freelancer->upcomingCount() }} }, then: () => $wire.setActive({{ $freelancer->id }}, false) })">تعطيل</button>
                @else
                    <button type="button" class="btn sm o" data-enable wire:click="setActive({{ $freelancer->id }}, true)">تفعيل</button>
                @endif
                <button type="button" class="btn sm o err-t" data-delete x-data
                        x-on:click="$wire.canDelete({{ $freelancer->id }}).then(ok => ok && Dania.confirm({ code: 'C-002', title: 'حذف فري لانسر', danger: true, vars: { 'الاسم': @js($freelancer->name) }, then: () => $wire.delete() }))">
                    <x-icon name="trash" /> حذف</button>
            </div>
            <dl class="kv">
                <dt>الرقم</dt><dd><x-phone-links :number="$freelancer->whatsapp" /></dd>
                <dt>الأدوار</dt>
                <dd data-roles>
                    @forelse ($freelancer->roles as $role)
                        <span class="bd tg-mut">{{ $role->name }}@if ($role->pivot->usual_fee_fils !== null) · {{ money((int) $role->pivot->usual_fee_fils) }}@endif</span>
                    @empty
                        —
                    @endforelse
                </dd>
                <dt>الملاحظات</dt><dd>{{ $freelancer->notes ?: '—' }}</dd>
            </dl>
        </section>

        <div class="mbar four" data-figures>
            <span><small>عدد التعيينات</small><b data-fig="count">{{ $figures['count'] }}</b></span>
            <span><small>إجمالي المستحق</small><b data-fig="due">{{ money($figures['due']) }}</b></span>
            <span><small>المدفوع</small><b data-fig="paid">{{ money($figures['paid']) }}</b></span>
            <span><small>المتبقي</small><b data-fig="remaining" @class(['err-t' => $figures['remaining'] > 0])>{{ money($figures['remaining']) }}</b></span>
        </div>

        <div class="tabs" role="tablist">
            @foreach ($this->tabs() as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="show('{{ $key }}')" data-tab="{{ $key }}">{{ $label }}</button>
            @endforeach
        </div>

        <section class="card tpane" role="tabpanel" data-pane="{{ $tab }}">
            @if ($tab === 'statement')
                @php
                    $list = $this->listView();
                    $none = 'لا توجد تعيينات في هذه الفترة.';
                    $isDue = fn ($p) => $p->status === PayableStatus::Due;
                    $totals = $this->totals();
                    $all = $this->allTicked();
                @endphp
                <div class="row" style="flex-wrap:wrap;gap:6px;margin-bottom:8px">
                    <span class="grow"></span>
                    <button type="button" class="btn sm o" data-print-statement wire:click="openPrint" @disabled($list['total'] === 0)><x-icon name="print" /> طباعة الكشف</button>
                    <x-list.export class="sm" :disabled="$list['total'] === 0" />
                </div>

                <x-list :list="$list" placeholder="رقم الحجز" :empty-text="$none" :no-results-text="$none">
                    <div class="row small" style="gap:14px;flex-wrap:wrap;margin:2px 0 8px" data-totals>
                        <span>المستحق <b class="num" data-total-due>{{ money($totals['due']) }}</b></span>
                        <span>المدفوع <b class="num" data-total-paid>{{ money($totals['paid']) }}</b></span>
                        <span>المتبقي <b class="num" data-total-remaining>{{ money($totals['remaining']) }}</b></span>
                    </div>

                    @if ($selected)
                        <div class="card row bulkbar" data-bulkbar>
                            <b>{{ count($selected) }} محدد</b>
                            <button type="button" class="btn sm" data-bulk data-save wire:click="openBulk">دفع المحدد</button>
                            <button type="button" class="btn sm g" data-clear-selection wire:click="clearSelection">إلغاء التحديد</button>
                        </div>
                    @endif

                    <div class="card scroll only-desk">
                        <table class="tbl btbl">
                            <thead>
                                <tr>
                                    <th style="width:34px">
                                        @if ($this->listRows->getCollection()->contains($isDue))
                                            <input type="checkbox" wire:key="all-{{ $all ? 'on' : 'off' }}" wire:click="togglePage" @checked($all) aria-label="تحديد الكل" data-pick-all>
                                        @endif
                                    </th>
                                    <x-list.th :list="$list" key="event_day" label="تاريخ المناسبة" sortable />
                                    <th>رقم الحجز</th>
                                    <th>نوع المناسبة</th>
                                    <th>الدور</th>
                                    <x-list.th :list="$list" key="amount_fils" label="المبلغ" sortable />
                                    <th>الحالة</th>
                                    <th>تاريخ الدفع وطريقته</th>
                                    <th><span class="sr">إجراءات</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($this->listRows as $p)
                                    <tr data-row="{{ $p->id }}" wire:key="p{{ $p->id }}">
                                        <td>@if ($isDue($p))<input type="checkbox" value="{{ $p->id }}" wire:model.live="selected" aria-label="تحديد" data-pick>@endif</td>
                                        <td class="num">{{ FreelancerPage::day($p) ?? '—' }}</td>
                                        <td>@if ($p->booking)<a href="{{ route('bkg07', $p->booking_id) }}" class="num lnk" dir="ltr" data-booking>{{ $p->booking->number }}</a>@else—@endif</td>
                                        <td>{{ $p->booking?->eventType?->name ?? '—' }}</td>
                                        <td>{{ $p->assignment?->role?->name ?? '—' }}</td>
                                        <td class="num">{{ money((int) $p->amount_fils) }}</td>
                                        <td>
                                            <x-badge group="payable" :status="$p->status->value" />
                                            @if (FreelancerPage::isPartlyPaid($p)) <span class="bd tg-price" data-partial>مدفوع جزئياً</span>@endif
                                        </td>
                                        <td class="num" data-paid-on>{{ FreelancerPage::paidText($p) ?? '—' }}</td>
                                        <td class="acts">@if ($isDue($p))<button type="button" class="btn sm" data-pay data-save wire:click="openPay({{ $p->id }})">تسجيل الدفع</button>@endif</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="only-mob">
                        @foreach ($this->listCards as $p)
                            <article class="card bcard" data-card="{{ $p->id }}" wire:key="c{{ $p->id }}">
                                <div class="row" style="flex-wrap:wrap">
                                    @if ($isDue($p))<input type="checkbox" value="{{ $p->id }}" wire:model.live="selected" aria-label="تحديد">@endif
                                    <b class="num">{{ FreelancerPage::day($p) ?? '—' }}</b>
                                    @if ($p->booking)<a href="{{ route('bkg07', $p->booking_id) }}" class="num lnk" dir="ltr">{{ $p->booking->number }}</a>@endif
                                    <span class="grow"></span>
                                    <x-badge group="payable" :status="$p->status->value" />
                                </div>
                                <div class="small">{{ $p->booking?->eventType?->name ?? '—' }} · {{ $p->assignment?->role?->name ?? '—' }} · <b class="num">{{ money((int) $p->amount_fils) }}</b>@if (FreelancerPage::isPartlyPaid($p)) · مدفوع {{ money((int) $p->paid_fils) }}@endif</div>
                                @if ($isDue($p))
                                    <div class="row" style="gap:6px;flex-wrap:wrap;margin-top:4px"><button type="button" class="btn sm" data-pay data-save wire:click="openPay({{ $p->id }})">تسجيل الدفع</button></div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                </x-list>
            @elseif ($tab === 'upcoming')
                @forelse ($this->upcoming() as $a)
                    @php $b = $a->booking; @endphp
                    <div class="trow" data-assignment="{{ $a->id }}" wire:key="a{{ $a->id }}">
                        <div>
                            <b class="num">{{ $b->list_at ? AmmanTime::dayLabel($b->list_at).($b->starts_at ? ' · '.AmmanTime::time($b->starts_at->format('H:i')) : '') : 'بلا موعد' }}</b>
                            <a href="{{ route('bkg07', $b->id) }}" class="num lnk" dir="ltr" data-booking>{{ $b->number }}</a>
                            <div class="small">
                                {{ $b->eventType?->name ?? $b->type->label() }} · {{ $a->role?->name ?? '—' }} · <span class="num">{{ money((int) $a->amount_fils) }}</span>@if ($b->venue) · {{ $b->venue }}@endif
                                <x-badge :status="$b->status->value" />
                            </div>
                        </div>
                        <div>
                            @if ($a->confirmation_status === ConfirmationStatus::Confirmed)
                                <span class="bd st-ok" data-confirmed>مؤكد</span>
                                @if ($a->confirmer && $a->confirmed_at)<div class="small muted" data-confirmed-by>بواسطة {{ $a->confirmer->name }} في {{ AmmanTime::dateTime($a->confirmed_at) }}</div>@endif
                            @elseif (FreelancerPage::canConfirm($a))
                                <button type="button" class="btn sm o" data-confirm-assign data-save wire:click="confirmAssignment({{ $a->id }})">تأشير كمؤكد</button>
                            @else
                                <span class="bd st-draft" data-notyet>الرسالة عند التأكيد</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="muted">لا توجد تعيينات قادمة.</p>
                @endforelse
            @elseif ($tab === 'log')
                <x-history :for="$freelancer" />
            @endif
        </section>

        <livewire:freelancers.freelancer-form />
        @include('livewire.finance.pay-window')
        <x-print-preview />
    @endif
</div>
