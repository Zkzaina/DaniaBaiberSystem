{{-- BKG-04 · نموذج حجز رسم حنة (US-045): one short page for a phone, with no team, stock or extras (BR-022). --}}
@php
    use App\Support\Money;
@endphp
<div x-data="{
        today: @js(now(\App\Support\AmmanTime::ZONE)->toDateString()),
        close() {
            const go = () => { Dania.markClean(); location.href = @js($backUrl); };
            Dania.isDirty() ? Dania.confirm({ code: 'C-001', title: 'تغييرات غير محفوظة', then: go }) : go();
        },
        pastDate(input) {
            const d = Dania.parseDate(input.value);
            if (d && d < this.today) {
                Dania.confirm({
                    code: 'C-109', title: 'تاريخ في الماضي', vars: { 'التاريخ': Dania.fmtDate(d) },
                    then: () => $wire.set('pastOk', true),
                    onCancel: () => { $wire.set('pastOk', false); $wire.set('event_date', ''); input.value = ''; input.focus(); },
                });
            }
        },
    }"
    x-on:confirm-past-date.window="Dania.confirm({ code: 'C-109', title: 'تاريخ في الماضي', vars: { 'التاريخ': $event.detail.date }, then: () => $wire.continuePast() })">
    <div class="fhd">
        <button type="button" class="ib" data-close aria-label="إغلاق دون حفظ" x-on:click="close()"><x-icon name="close" /></button>
        <h2>{{ $title }}</h2>
        <span></span>
    </div>

    @if ($blocked !== '')
        <div class="warnbox" role="alert" data-blocked>{{ $blocked }}</div>
    @endif

    <div class="infobox" data-henna-total>
        <x-icon name="pct" />
        <span>مجموع رسم الحنة المسجّل باسمك اليوم: <b class="num">{{ Money::format($total) }}</b>. النسبة تُستحق من {{ Money::number($threshold) }} د.أ.</span>
    </div>

    <form class="bf" wire:submit="save" data-dirty-guard novalidate>
        <section class="card bsec on">
            <x-field name="branch_id" label="الفرع" required>
                <select id="branch_id" class="in" wire:model="branch_id" @disabled($blocked !== '')>
                    @foreach ($branches as $br)
                        <option value="{{ $br->id }}">{{ $br->name }}</option>
                    @endforeach
                </select>
            </x-field>

            <livewire:customers.customer-picker wire:model.live="customer_id" />
                <livewire:customers.customer-form />

            <div class="g2">
                <x-date name="event_date" label="التاريخ" required wire:model="event_date" x-on:change="pastDate($event.target)" />
                <x-time name="start" label="وقت البداية" required wire:model.live.blur="start" />
                <x-time name="end" label="وقت النهاية" required wire:model.live.blur="end" />
            </div>

            <x-field name="venue" label="المكان">
                <input id="venue" class="in" maxlength="100" wire:model="venue">
            </x-field>

            <x-amount name="final_price" label="المبلغ" required wire:model.live.blur="final_price" />

            @if (! $editing)
                <x-amount name="paid_now" label="المدفوع الآن" wire:model.live.blur="paid_now" />

                <x-field name="pay_method" label="طريقة الدفع">
                    <div class="segw" role="radiogroup" aria-label="طريقة الدفع" id="pay_method">
                        @foreach ($methods as $value => $label)
                            <label wire:key="pm-{{ $value }}"><input type="radio" name="pay_method" value="{{ $value }}" wire:model.live="pay_method" data-method="{{ $value }}"> {{ $label }}</label>
                        @endforeach
                    </div>
                </x-field>

                @if ($showsBox)
                    <x-field name="cash_branch_id" label="الصندوق" required>
                        <select id="cash_branch_id" class="in" wire:model="cash_branch_id">
                            @foreach ($branches as $br)
                                <option value="{{ $br->id }}">{{ $br->name }}</option>
                            @endforeach
                        </select>
                    </x-field>
                @endif

                @if ($showsComplete)
                    <label class="check" data-complete-now>
                        <input type="checkbox" wire:model="complete_now">
                        <span>إنهاء الحجز الآن</span>
                    </label>
                @endif
            @endif

            <x-field name="notes" label="ملاحظات">
                <textarea id="notes" class="in" rows="3" maxlength="1000" wire:model="notes"></textarea>
            </x-field>
        </section>

        <div class="fbar">
            <div class="tot" data-totals><span>المبلغ<b data-tfinal>{{ $totals['final'] }}</b></span><span>المتبقي<b data-trem>{{ $totals['remaining'] }}</b></span></div>
            <div class="btns">
                @if ($editing)
                    <button type="submit" class="btn" data-save wire:loading.attr="disabled" @disabled($blocked !== '')>حفظ التعديلات</button>
                @else
                    <button type="submit" class="btn" data-save wire:loading.attr="disabled">حفظ</button>
                    <button type="button" class="btn o" data-save-new wire:click="saveAndNew" wire:loading.attr="disabled">حفظ وإضافة آخر</button>
                @endif
            </div>
        </div>
    </form>
</div>
