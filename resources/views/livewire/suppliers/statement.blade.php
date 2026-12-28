{{-- SUP-03 · كشف المورد (US-032), as the prototype: header card, figures, tabs. «الكشف» is a table on a computer and cards on a
     phone, with the payment window (FIN-02's, with C-602 first) and the print preview (CMP-12). --}}
@php
    use App\Enums\PayableStatus;
    use App\Livewire\Bookings\BookingPage;
    use App\Livewire\Suppliers\SupplierStatementPage;
    use App\Support\AmmanTime;
    use App\Support\SupplierItems;
@endphp
<div>
    @if (! $supplier)
        <x-state kind="notfound" />
    @else
        <section class="card hc" data-supplier-head>
            <div class="tl">
                <b>{{ $supplier->name }}</b>
                @if ($supplier->is_active)<span class="bd st-ok" data-active>نشط</span>@else<span class="bd st-draft" data-inactive>معطّل</span>@endif
                <span class="grow"></span>
                <button type="button" class="btn sm o" data-edit x-on:click="Livewire.dispatch('open-supplier-form', { id: {{ $supplier->id }} })"><x-icon name="doc" /> تعديل</button>
                <button type="button" class="btn sm" data-pay-supplier data-save wire:click="openSupplierPay" @disabled(($figures['remaining'] ?? 0) <= 0)>
                    <x-icon name="money" /> تسجيل دفعة للمورد</button>
            </div>
            <dl class="kv">
                <dt>ما يورّده</dt><dd>{{ $supplier->supplies ?: '—' }}</dd>
                <dt>الرقم</dt>
                <dd>
                    @if ($supplier->phone || $supplier->whatsapp)
                        <x-phone-links :number="$supplier->phone ?: $supplier->whatsapp" />
                    @else
                        —
                    @endif
                </dd>
                @if ($supplier->notes)
                    <dt>ملاحظات</dt><dd>{{ $supplier->notes }}</dd>
                @endif
            </dl>
        </section>

        <div class="mbar" data-figures>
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
                <div class="ftop">
                    <x-date name="from" label="من" wire:model.live="from" />
                    <x-date name="to" label="إلى" wire:model.live="to" />
                    <span class="grow"></span>
                    <button type="button" class="btn sm o" data-print-statement wire:click="openPrint" @disabled(count($rows) === 0)><x-icon name="print" /> طباعة الكشف</button>
                    <button type="button" class="btn sm o" data-export wire:click="export" @disabled(count($rows) === 0)><x-icon name="dl" /> تصدير</button>
                </div>
                @if ($period['error'])
                    <p class="err-t" data-period-error>{{ $period['error'] }}</p>
                @endif

                @if (count($rows) === 0)
                    <p class="muted" data-empty>لا توجد حركات لهذا المورد.</p>
                @else
                    <div class="scroll only-desk">
                        <table class="tbl btbl">
                            <thead>
                                <tr>
                                    <th>التاريخ</th>
                                    <th>البيان</th>
                                    <th>المستحق</th>
                                    <th>المدفوع</th>
                                    <th>الرصيد بعد الحركة</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $r)
                                    <tr data-line="{{ $r['kind'] }}" wire:key="l{{ $r['kind'] }}{{ $r['id'] }}">
                                        <td class="num">{{ SupplierStatementPage::day($r['day']) }}</td>
                                        <td>
                                            @if ($r['kind'] === 'due')
                                                @if ($r['payable']->booking_id)
                                                    <a href="{{ route('bkg07', $r['payable']->booking_id) }}" class="lnk" data-booking>{{ $r['text'] }}</a>
                                                @elseif ($r['payable']->purchase_id)
                                                    <a href="{{ route('sup05', $r['payable']->purchase_id) }}" class="lnk" data-purchase>{{ $r['text'] }}</a>
                                                @else
                                                    {{ $r['text'] }}
                                                @endif
                                                <x-badge group="payable" :status="$r['payable']->status->value" />
                                                @if ($r['payable']->status === PayableStatus::Due && (int) $r['payable']->paid_fils > 0)
                                                    <span class="bd tg-price" data-partial>مدفوع جزئياً</span>
                                                @endif
                                            @else
                                                {{ $r['text'] }}@if ($r['method']) · {{ $r['method'] }}@endif
                                            @endif
                                        </td>
                                        <td class="num" data-due>{{ $r['due'] !== null ? money($r['due']) : '' }}</td>
                                        <td class="num" data-paid>{{ $r['paid'] !== null ? money($r['paid']) : '' }}</td>
                                        <td class="num" data-balance><b @class(['warn-t' => $r['balance'] > 0])>{{ money($r['balance']) }}</b></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="only-mob">
                        @foreach ($rows as $r)
                            <article class="card bcard" data-card="{{ $r['kind'] }}{{ $r['id'] }}" wire:key="c{{ $r['kind'] }}{{ $r['id'] }}">
                                <div class="row" style="flex-wrap:wrap">
                                    <b class="num">{{ SupplierStatementPage::day($r['day']) }}</b>
                                    <span class="grow"></span>
                                    @if ($r['kind'] === 'due')<x-badge group="payable" :status="$r['payable']->status->value" />@endif
                                </div>
                                <div class="small">{{ $r['text'] }}@if ($r['method']) · {{ $r['method'] }}@endif</div>
                                <div class="small">
                                    @if ($r['due'] !== null)المستحق <b class="num">{{ money($r['due']) }}</b>@endif
                                    @if ($r['paid'] !== null)المدفوع <b class="num">{{ money($r['paid']) }}</b>@endif
                                    · الرصيد <b class="num">{{ money($r['balance']) }}</b>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            @elseif ($tab === 'upcoming')
                @forelse ($this->upcoming() as $item)
                    @php $b = $item->booking; @endphp
                    <div class="trow" data-item="{{ $item->id }}" wire:key="i{{ $item->id }}">
                        <div>
                            <b class="num">{{ $b->list_at ? AmmanTime::dayLabel($b->list_at) : 'بلا موعد' }}</b>
                            <a href="{{ route('bkg07', $b->id) }}" class="num lnk" dir="ltr" data-booking>{{ $b->number }}</a>
                            <div class="small">{{ $item->name_snapshot }} × {{ $item->qty }} · <span data-status>{{ BookingPage::EXTERNAL_STATUS[SupplierItems::status($item)] ?? '' }}</span></div>
                        </div>
                        <div>
                            @if ($item->supplier_confirmed_at)
                                <span class="bd st-ok" data-confirmed>مؤكد</span>
                            @elseif (SupplierItems::canConfirm($b, $item))
                                <button type="button" class="btn sm o" data-confirm-item data-save wire:click="confirmSupplier({{ $item->id }})">تأشير كمؤكد</button>
                            @else
                                <span class="bd st-draft" data-notyet>غير مؤكد</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="muted" data-empty>لا توجد حجوزات قادمة لهذا المورد.</p>
                @endforelse
            @elseif ($tab === 'purchases')
                <div class="row" style="margin-bottom:8px">
                    <span class="grow"></span>
                    @if ($supplier->is_active)
                        <a href="{{ route('sup05.new', ['supplier' => $supplier->id]) }}" class="btn sm" data-new-order><x-icon name="plus" /> أمر شراء</a>
                    @else
                        <button type="button" class="btn sm" disabled data-new-order>أمر شراء</button>
                    @endif
                </div>
                @forelse ($this->purchases() as $p)
                    <div class="trow" data-purchase="{{ $p->id }}" wire:key="p{{ $p->id }}">
                        <div>
                            <a href="{{ route('sup05', $p->id) }}" class="num lnk" dir="ltr">{{ $p->number }}</a>
                            <div class="small">طلب {{ AmmanTime::date($p->order_date) }} · التسليم المتوقع {{ AmmanTime::date($p->expected_date) }}</div>
                        </div>
                        <div class="num">
                            <span class="bd">{{ $p->status->label() }}</span>
                            <b>{{ money((int) $p->total_fils) }}</b>
                        </div>
                    </div>
                @empty
                    <p class="muted" data-empty>لا توجد أوامر شراء لهذا المورد.</p>
                @endforelse
            @elseif ($tab === 'log')
                <x-history :for="$supplier" />
            @endif
        </section>

        @include('livewire.finance.pay-window')
        <livewire:suppliers.supplier-form />
        <x-print-preview />
    @endif
</div>
