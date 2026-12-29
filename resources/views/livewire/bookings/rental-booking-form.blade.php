{{-- BKG-05 · نموذج حجز تأجير أغراض (US-046), as the prototype: one page of folding sections. A confirmed rental (US-087) keeps its
     lines, transport and payments read only. --}}
@php
    use App\Support\Money;
@endphp
<div x-data="{
        today: @js(now(\App\Support\AmmanTime::ZONE)->toDateString()),
        close() {
            const go = () => { Dania.markClean(); location.href = @js($backUrl); };
            Dania.isDirty() ? Dania.confirm({ code: 'C-001', title: 'تغييرات غير محفوظة', then: go }) : go();
        },
        draft() {
            $wire.checkDraft().then(ok => ok === true && Dania.confirm({ code: 'C-102', title: 'حفظ كمسودة', then: () => { Dania.markClean(); return $wire.saveDraft(); } }));
        },
        confirmBooking() {
            $wire.checkConfirm().then(amount => typeof amount === 'string' && Dania.confirm({ code: 'C-103', title: 'تأكيد الحجز', vars: { 'المبلغ': amount }, then: () => { Dania.markClean(); return $wire.saveConfirm(); } }));
        },
        saveChanges() {
            $wire.checkChanges().then(names => {
                if (! Array.isArray(names)) { return; }
                const save = () => { Dania.markClean(); return $wire.saveChanges(); };
                names.length > 0 ? Dania.confirm({ code: 'C-113', title: 'حفظ التعديلات', vars: { 'القائمة': names.join('، ') }, then: save }) : save();
            });
        },
        pastDate(input) {
            const d = Dania.parseDate(input.value);
            if (d && d < this.today) {
                Dania.confirm({
                    code: 'C-109', title: 'تاريخ في الماضي', vars: { 'التاريخ': Dania.fmtDate(d) },
                    onCancel: () => { $wire.set('pickup_date', ''); input.value = ''; input.focus(); },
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

    <form class="bf" x-on:submit.prevent="{{ $editing ? 'saveChanges()' : 'confirmBooking()' }}" data-dirty-guard data-rental-form novalidate>
        <details class="card bsec on" open>
            <summary>الأساسيات</summary>
            <x-field name="branch_id" label="الفرع" required>
                <select id="branch_id" class="in" data-branch @disabled($blocked !== '')
                        x-on:change="const v = $el.value, cur = @js((string) $branch_id), name = $el.selectedOptions[0]?.textContent.trim() ?? ''; if ({{ $editing ? 0 : count($lines) }} > 0) { $el.value = cur; Dania.confirm({ code: 'C-117', vars: { 'الفرع': name }, then: () => { $el.value = v; $wire.changeBranch(v) } }) } else { $wire.{{ $editing ? "set('branch_id', v)" : 'changeBranch(v)' }} }">
                    @foreach ($branches as $br)
                        <option value="{{ $br->id }}" @selected((string) $branch_id === (string) $br->id)>{{ $br->name }}</option>
                    @endforeach
                </select>
            </x-field>

            <livewire:customers.customer-picker wire:model.live="customer_id" />
                <livewire:customers.customer-form />

            <x-field name="event_type_id" label="نوع المناسبة">
                <select id="event_type_id" class="in" wire:model="event_type_id">
                    <option value="">—</option>
                    @foreach ($eventTypes as $t)
                        <option value="{{ $t->id }}">{{ $t->name }}</option>
                    @endforeach
                </select>
            </x-field>

            <div class="g2">
                <x-date name="pickup_date" label="موعد الاستلام: التاريخ" required wire:model.live.blur="pickup_date" x-on:change="pastDate($event.target)" />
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

            @include('livewire.bookings.partials.map-field')
        </details>

        <details class="card bsec on" open>
            <summary>الأغراض</summary>
            <div id="lines" data-lines>
                @foreach ([['inventory_item', 'أغراض المخزون', 'غرض من المخزون'], ['external_item', 'المخزون الخارجي', 'غرض من مورد']] as [$type, $title, $label])
                    <div class="lgrp" data-group="{{ $type }}" @if ($loop->first) style="border:0;margin-top:0;padding-top:0" @endif>
                        <div class="hd">
                            <h4>{{ $title }}</h4>
                            @unless ($editing)<button type="button" class="btn sm o" wire:click="openLine('{{ $type }}')" data-add="{{ $type }}"><x-icon name="plus" /> {{ $label }}</button>@endunless
                        </div>
                        @forelse (array_filter($lineRows, fn ($l) => $l['row']['type'] === $type) as $i => $l)
                            @include('livewire.bookings.partials.form-line', ['row' => $l['row'], 'index' => $i, 'kid' => false, 'warning' => $l['warning']])
                        @empty
                            <p class="emptyl">لا يوجد.</p>
                        @endforelse
                    </div>
                @endforeach
            </div>
            @error('lines')<div class="ferr" role="alert" data-lines-error>{{ $message }}</div>@enderror

            {{-- «+ مورد جديد» in BKG-08 (field 10) opens SUP-02 in its short form (US-034-c) --}}
            <livewire:suppliers.supplier-form />
            @if ($lineWindow !== null)
                <livewire:bookings.line-editor :branch-id="(int) $branch_id" :kind="$lineWindow['kind']" :index="$lineWindow['index']" :prefill="$lineWindow['prefill']" :timing="$timing" :held="$lineWindow['held']" :event-date="$pickupDay" :booking-id="$bookingId" :key="'line-'.($lineWindow['index'] ?? 'new').'-'.$lineWindow['kind']" />
            @endif
        </details>

        <details class="card bsec on" open>
            <summary>المواصلات</summary>
            @include('livewire.bookings.partials.transport-fields')
            @if ($teamWindow !== null)
                <livewire:bookings.team-assignment :index="$teamWindow['index']" :prefill="$teamWindow['prefill']" :others="[]" key="driver-form" />
            @endif
        </details>

        <details class="card bsec on" open>
            <summary>طلبات أخرى ومدفوعات خارجية</summary>
            <div data-lines2>
                @foreach ([['other_request', 'طلبات أخرى', 'طلب آخر'], [\App\Support\BookingLines::EXTERNAL_PAYMENT, 'مدفوعات خارجية', 'مدفوع خارجي']] as [$type, $title, $label])
                    <div class="lgrp" data-group="{{ $type }}" @if ($loop->first) style="border:0;margin-top:0;padding-top:0" @endif>
                        <div class="hd">
                            <h4>{{ $title }}</h4>
                            @unless ($editing)<button type="button" class="btn sm o" wire:click="openLine('{{ $type }}')" data-add="{{ $type }}"><x-icon name="plus" /> {{ $label }}</button>@endunless
                        </div>
                        @forelse (array_filter($lineRows, fn ($l) => $l['row']['type'] === $type) as $i => $l)
                            @include('livewire.bookings.partials.form-line', ['row' => $l['row'], 'index' => $i, 'kid' => false, 'warning' => $l['warning']])
                        @empty
                            <p class="emptyl">لا يوجد.</p>
                        @endforelse
                    </div>
                @endforeach
            </div>
        </details>

        <details class="card bsec on" open>
            <summary>الأسعار</summary>
            <dl class="sum" data-amounts>
                <dt>السعر المقترح</dt><dd class="num" data-suggested>{{ Money::format($suggested) }}</dd>
            </dl>
            <x-amount name="final_price" label="السعر النهائي" required wire:model.live.blur="final_price" />
            @if ($finalDiff)
                <p class="small" data-final-diff>{{ $finalDiff }}</p>
            @endif
            @if ($differs)
                <button type="button" class="btn sm g" data-act="accept-suggested" wire:click="acceptSuggested">اعتماد السعر المقترح</button>
            @endif
        </details>

        <details class="card bsec on" open>
            @if ($editing)
                <summary>مراجعة التغييرات</summary>
                @include('livewire.bookings.partials.change-rows')
            @else
                <summary>الدفع والتأمين</summary>
                @include('livewire.bookings.partials.deposit-fields')
            @endif
        </details>

        <details class="card bsec on" open>
            <summary>ملاحظات وصور</summary>
            <x-field name="notes" label="ملاحظات">
                <textarea id="notes" class="in" rows="3" maxlength="1000" wire:model="notes"></textarea>
            </x-field>
            <x-photos field="photos" label="صور مرفقة (حتى 10)" :items="$this->photoItems('photos')" />
        </details>

        <div class="fbar">
            <div class="tot" data-totals><span>السعر النهائي<b data-tfinal>{{ $totals['final'] }}</b></span><span>المتبقي<b data-trem>{{ $totals['remaining'] }}</b></span></div>
            <div class="btns">
                @if ($editing)
                    <button type="submit" class="btn" data-save data-save-changes wire:loading.attr="disabled">حفظ التعديلات</button>
                @else
                    <button type="submit" class="btn" data-save wire:loading.attr="disabled" @disabled($blocked !== '')>حفظ وتأكيد</button>
                    <button type="button" class="btn o" data-save-draft x-on:click="draft()" wire:loading.attr="disabled" @disabled($blocked !== '')>حفظ كمسودة</button>
                @endif
            </div>
        </div>
    </form>
</div>
