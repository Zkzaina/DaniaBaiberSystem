{{-- SUP-05 · نموذج أمر شراء (US-033), as the prototype: editable while awaiting, read-only once received or cancelled. --}}
@php
    $readOnly = $po && ! $po->isAwaiting();
@endphp
<div>
    <div class="ph">
        <h2>@if ($po)أمر الشراء <bdi class="num" dir="ltr">{{ $po->number }}</bdi>@else أمر شراء جديد @endif</h2>
        @if ($po)
            <span class="bd {{ $po->status->badge() }}" data-status>{{ $po->status->label() }}</span>
            @if ($readOnly)<span class="bd {{ $po->payState()[2] }}">{{ $po->payState()[1] }}</span>@endif
        @endif
    </div>

    @if ($readOnly)
        @if ($po->status === \App\Enums\PurchaseStatus::Cancelled)
            <div class="banner e" role="status" data-cancelled><x-icon name="alert" /><span>أُلغي هذا الأمر وشحنته{{ $po->cancelled_at ? ' في '.\App\Support\AmmanTime::dateTime($po->cancelled_at) : '' }}.</span></div>
        @else
            <div class="banner i" role="status" data-received><x-icon name="check" /><span>استُلمت الشحنة في {{ $po->received_at ? \App\Support\AmmanTime::dateTime($po->received_at) : '—' }} — {{ $po->receiver?->name ?? '—' }}. لا يمكن تعديل الأمر بعد الاستلام.</span></div>
        @endif

        <section class="card fsec">
            <h3>البيانات</h3>
            <dl class="kv">
                <dt>المورد</dt><dd><a href="{{ route('sup03', $po->supplier_id) }}" style="color:var(--wine)">{{ $po->supplier?->name }}</a></dd>
                <dt>تاريخ الأمر</dt><dd class="num">{{ \App\Support\AmmanTime::date($po->order_date) }}</dd>
                <dt>التاريخ المتوقع</dt><dd class="num">{{ \App\Support\AmmanTime::date($po->expected_date) }}</dd>
                <dt>سجّله</dt><dd>{{ $po->creator?->name ?? '—' }}</dd>
                @if ($po->notes)<dt>ملاحظات</dt><dd>{{ $po->notes }}</dd>@endif
            </dl>
        </section>
        <section class="card fsec">
            <h3>الأصناف</h3>
            <div class="scroll">
                <table class="tbl" data-lines-ro>
                    <thead><tr><th>المنتج</th><th>الكمية</th><th>سعر الوحدة</th><th>الإجمالي</th></tr></thead>
                    <tbody>
                        @foreach ($po->lines as $l)
                            <tr><td>{{ $l->product?->name ?? '—' }}</td><td class="num">{{ $l->qty }}</td><td class="num">{{ money((int) $l->unit_cost_fils) }}</td><td class="num">{{ money((int) $l->total_fils) }}</td></tr>
                        @endforeach
                        <tr><th colspan="3">الإجمالي العام</th><th class="num">{{ money((int) $po->total_fils) }}</th></tr>
                    </tbody>
                </table>
            </div>
        </section>
        @if ($po->status === \App\Enums\PurchaseStatus::Received)
            {{-- the receipt photos are added with WH-05 (US-059) --}}
            <section class="card fsec" data-receipt>
                <h3>صور الاستلام</h3>
                <p style="margin-top:8px"><b>ملاحظة المستودع:</b> {{ $po->wh_note ?: '—' }}</p>
            </section>
        @endif
        @can(\App\Support\AuditHistory::GATE)
            <section class="card fsec"><h3>السجل</h3><x-history :for="$po" /></section>
        @endcan
    @else
        @php
            $paid = $po ? $po->paidFils() : 0;
            $lines = $this->orderedLines();
            $total = $this->total();
            $products = $this->products();
        @endphp
        @if ($po && $paid > 0)
            <div class="banner i" role="status" data-paid><x-icon name="money" /><span>مدفوع من هذا الأمر {{ money($paid) }}.</span></div>
        @endif

        <form wire:submit="save" data-dirty-guard novalidate>
            <section class="card fsec">
                <h3>البيانات</h3>
                <x-field name="supplier_id" label="المورد" required>
                    <div class="row">
                        <select id="supplier_id" class="in grow" wire:model="supplier_id">
                            <option value="">اختاري المورد…</option>
                            @foreach ($this->suppliers() as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                        @unless ($po)
                            <button type="button" class="btn o" data-newsup x-data x-on:click="Livewire.dispatch('open-supplier-form', { short: true, picker: 'po' })">+ مورد جديد</button>
                        @endunless
                    </div>
                </x-field>
                <div class="g2">
                    <x-date name="order_date" label="تاريخ الأمر" required wire:model="order_date" />
                    <x-date name="expected_date" label="التاريخ المتوقع للاستلام" required wire:model="expected_date" />
                </div>
            </section>

            <section class="card fsec">
                <h3>الأصناف</h3>
                <div class="pline plhead small muted" aria-hidden="true"><span class="grow">المنتج</span><span style="width:72px">الكمية</span><span style="width:96px">سعر الوحدة</span><span style="min-width:80px">الإجمالي</span><span style="width:44px"></span></div>
                <div @class(['f', 'bad' => $errors->has('lines')]) data-linesf style="margin:0">
                    @forelse ($lines as $k => $l)
                        @php
                            $err = $errors->first("lines.l$k.product_id") ?: $errors->first("lines.l$k.qty") ?: $errors->first("lines.l$k.unit");
                            $lt = $this->lineTotal($l);
                        @endphp
                        <div @class(['pline', 'bad' => $err]) data-line wire:key="l{{ $k }}">
                            <select class="in grow" wire:model.live="lines.l{{ $k }}.product_id" aria-label="المنتج" data-product>
                                <option value="">اختاري المنتج…</option>
                                @foreach ($products as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </select>
                            <input class="in num" wire:model.blur="lines.l{{ $k }}.qty" inputmode="numeric" dir="ltr" style="width:72px;text-align:left" aria-label="الكمية" data-qty autocomplete="off">
                            <input class="in num" wire:model.blur="lines.l{{ $k }}.unit" inputmode="decimal" dir="ltr" style="width:96px;text-align:left" aria-label="سعر الوحدة" placeholder="سعر الوحدة" data-unit autocomplete="off">
                            <b class="num" style="min-width:80px;text-align:left" data-line-total>{{ money($lt ?? 0) }}</b>
                            <button type="button" class="ib" aria-label="حذف السطر" wire:click="removeLine({{ $k }})" data-del-line><x-icon name="close" /></button>
                            <div class="ferr" role="alert">{{ $err }}</div>
                        </div>
                    @empty
                        <p class="muted small">أضيفي صنفاً واحداً على الأقل.</p>
                    @endforelse
                    <div class="ferr" id="lines-error" role="alert">{{ $errors->first('lines') }}</div>
                </div>
                <button type="button" class="btn sm o" data-add-line wire:click="addLine"><x-icon name="plus" /> صنف</button>
                <dl class="sum" style="margin-top:10px"><dt>الإجمالي العام</dt><dd><b class="num" data-total>{{ money($total) }}</b> <span class="small muted">مستحق المورد</span></dd></dl>
            </section>

            <section class="card fsec">
                <h3>ملاحظات</h3>
                <x-field name="notes" label="ملاحظات">
                    <textarea id="notes" class="in" rows="3" maxlength="500" wire:model="notes"></textarea>
                </x-field>
                <p class="hint">تظهر لموظف المستودع عند استلام الشحنة. الأسعار لا تظهر له.</p>
            </section>

            <div class="fbar">
                <div class="tot"><span>الإجمالي<b>{{ money($total) }}</b></span></div>
                <div class="btns">
                    <button type="submit" class="btn" data-save wire:loading.attr="disabled">حفظ</button>
                    <button type="button" class="btn o" data-cancel
                            x-on:click="const go = () => { Dania.markClean(); location.href = @js(route('sup04')); }; $el.closest('form').dataset.dirty ? Dania.confirm({ code: 'C-001', title: 'تغييرات غير محفوظة', then: go }) : go()">إلغاء</button>
                </div>
            </div>
        </form>

        @unless ($po)
            <livewire:suppliers.supplier-form />
        @endunless
    @endif
</div>
