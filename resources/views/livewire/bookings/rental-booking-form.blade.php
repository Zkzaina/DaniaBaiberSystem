{{-- BKG-05 · نموذج حجز تأجير أغراض (US-046): one page, the items of stock, the pickup and the return. --}}
@php
    use App\Enums\LineType;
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
                    onCancel: () => { input.value = ''; input.focus(); },
                });
            }
        },
    }">
    <div class="fhd">
        <button type="button" class="ib" data-close aria-label="إغلاق دون حفظ" x-on:click="close()"><x-icon name="close" /></button>
        <h2>{{ $title }}</h2>
        <span></span>
    </div>

    @if ($blocked !== '')
        <div class="warnbox" role="alert" data-blocked>{{ $blocked }}</div>
    @endif

    <form class="bf" wire:submit="saveConfirm" data-dirty-guard data-rental-form novalidate>
        <details class="card bsec on" open>
            <summary>الأساسيات</summary>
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
                <x-date name="pickup_date" label="موعد الاستلام: التاريخ" required wire:model="pickup_date" x-on:change="pastDate($event.target)" />
                <x-time name="pickup_time" label="موعد الاستلام: الوقت" required wire:model.live.blur="pickup_time" />
            </div>
            <div class="g2">
                <x-date name="return_date" label="موعد الإرجاع: التاريخ" required wire:model="return_date" />
                <x-time name="return_time" label="موعد الإرجاع: الوقت" required wire:model.live.blur="return_time" />
            </div>

            <x-field name="delivery_method" label="طريقة التسليم">
                <div class="segw" role="radiogroup" aria-label="طريقة التسليم" id="delivery_method">
                    <label><input type="radio" name="delivery_method" value="pickup" wire:model.live="delivery_method" data-delivery="pickup"> استلام من الفرع</label>
                    <label><input type="radio" name="delivery_method" value="delivery" wire:model.live="delivery_method" data-delivery="delivery"> توصيل</label>
                </div>
            </x-field>

            @if ($delivery_method === 'delivery')
                <x-field name="address" label="العنوان" required>
                    <input id="address" class="in" maxlength="300" wire:model="address">
                </x-field>
            @endif
        </details>

        <details class="card bsec on" open>
            <summary>الأغراض</summary>

            {{-- The item group, as the prototype (B.GROUPS.rental): its title and one «+» button on the same line. --}}
            <div id="lines" data-lines>
                <div class="lgrp" data-group="inventory_item" style="border:0;margin-top:0;padding-top:0">
                    <div class="hd">
                        <h4>أغراض المخزون</h4>
                        <button type="button" class="btn sm o" wire:click="openLine()" data-add-item><x-icon name="plus" /> غرض من المخزون</button>
                    </div>
                    @forelse ($lineRows as $i => $row)
                        <div class="pline" data-line="{{ $i }}">
                            <span class="grow">{{ $row['name'] }}</span>
                            <span class="num">× {{ $row['qty'] }}</span>
                            <button type="button" class="btn sm g" wire:click="openLine({{ $i }})">تعديل</button>
                            <button type="button" class="btn sm g" wire:click="removeLine({{ $i }})">حذف</button>
                        </div>
                    @empty
                        <p class="emptyl">لا يوجد.</p>
                    @endforelse
                </div>
            </div>
            @error('lines')<div class="ferr" role="alert" data-lines-error>{{ $message }}</div>@enderror

            @if ($lineWindow !== null)
                <livewire:bookings.line-editor :branch-id="(int) $branch_id" :kind="$lineWindow['kind']" :index="$lineWindow['index']" :prefill="$lineWindow['prefill']" :timing="$timing" :held="$lineWindow['held']" :event-date="$pickupDay" :booking-id="$bookingId" :key="'line-'.($lineWindow['index'] ?? 'new')" />
            @endif
        </details>

        <details class="card bsec on" open>
            <summary>الأسعار</summary>
            <x-amount name="final_price" label="السعر النهائي" required wire:model.live.blur="final_price" />
        </details>

        <details class="card bsec on" open>
            <summary>ملاحظات</summary>
            <x-field name="notes" label="ملاحظات">
                <textarea id="notes" class="in" rows="3" maxlength="1000" wire:model="notes"></textarea>
            </x-field>
        </details>

        <div class="fbar">
            <div class="tot" data-totals><span>السعر النهائي<b data-tfinal>{{ $totals['final'] }}</b></span><span>المتبقي<b data-trem>{{ $totals['remaining'] }}</b></span></div>
            <div class="btns">
                @if ($editing)
                    <button type="submit" class="btn" data-save wire:loading.attr="disabled" @disabled($blocked !== '')>حفظ وتأكيد</button>
                    <button type="button" class="btn o" data-save-draft wire:click="saveDraft" wire:loading.attr="disabled" @disabled($blocked !== '')>حفظ التعديلات</button>
                @else
                    <button type="submit" class="btn" data-save wire:loading.attr="disabled">حفظ وتأكيد</button>
                    <button type="button" class="btn o" data-save-draft wire:click="saveDraft" wire:loading.attr="disabled">حفظ كمسودة</button>
                @endif
            </div>
        </div>
    </form>
</div>
