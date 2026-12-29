{{-- BKG-06 · نموذج بيع منتجات (US-047): one page, the products sold, the payment and «إنهاء البيع الآن». A confirmed sale (US-087)
     keeps its lines, transport and payments read only. --}}
<div x-data="{
        close() {
            const go = () => { Dania.markClean(); location.href = @js($backUrl); };
            Dania.isDirty() ? Dania.confirm({ code: 'C-001', title: 'تغييرات غير محفوظة', then: go }) : go();
        },
        saveChanges() {
            $wire.checkChanges().then(names => {
                if (! Array.isArray(names)) { return; }
                const save = () => { Dania.markClean(); return $wire.saveChanges(); };
                names.length > 0 ? Dania.confirm({ code: 'C-113', title: 'حفظ التعديلات', vars: { 'القائمة': names.join('، ') }, then: save }) : save();
            });
        },
    }">
    <div class="fhd">
        <button type="button" class="ib" data-close aria-label="إغلاق دون حفظ" x-on:click="close()"><x-icon name="close" /></button>
        <h2>{{ $title }}</h2>
        <span></span>
    </div>

    <form class="bf" x-on:submit.prevent="{{ $editing ? 'saveChanges()' : '$wire.save()' }}" data-dirty-guard data-sale-form novalidate>
        <details class="card bsec on" open>
            <summary>الأساسيات</summary>
            <x-field name="branch_id" label="الفرع" required>
                <select id="branch_id" class="in" data-branch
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

            <x-date name="sale_date" label="التاريخ" required wire:model="sale_date" />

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
            <summary>المنتجات</summary>

            <div id="lines" data-lines>
                @foreach ([['product', 'المنتجات', 'منتج']] as [$type, $title, $label])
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

            @if ($lineWindow !== null)
                <livewire:bookings.line-editor :branch-id="(int) $branch_id" :kind="$lineWindow['kind']" :index="$lineWindow['index']" :prefill="$lineWindow['prefill']" :timing="[]" :held="$lineWindow['held']" :event-date="$saleDay" :key="'line-'.($lineWindow['index'] ?? 'new').'-'.$lineWindow['kind']" />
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
                <dt>السعر المقترح</dt><dd class="num" data-suggested>{{ $suggestedText }}</dd>
            </dl>
            <x-amount name="final_price" label="السعر النهائي" required wire:model.live.blur="final_price" />
            @if ($finalDiff)
                <p class="small" data-final-diff>{{ $finalDiff }}</p>
            @endif
            @if ($differs)
                <button type="button" class="btn sm g" data-act="accept-suggested" wire:click="acceptSuggested">اعتماد السعر المقترح</button>
            @endif
        </details>

        @if ($editing)
            <details class="card bsec on" open>
                <summary>مراجعة التغييرات</summary>
                @include('livewire.bookings.partials.change-rows')
            </details>
        @else
        <details class="card bsec on" open>
            <summary>الدفع</summary>
            <x-amount name="paid_now" label="المدفوع الآن" wire:model.live.blur="paid_now" />

            @if ($paid_now !== '')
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
                @if ($this->showsReference())
                    <x-field name="reference_no" label="رقم المرجع">
                        <input id="reference_no" class="in" dir="ltr" maxlength="50" wire:model="reference_no">
                    </x-field>
                @endif
            @endif

            @if ($showsComplete)
                <label class="check" data-complete-now>
                    <input type="checkbox" wire:model="complete_now">
                    <span>إنهاء البيع الآن</span>
                </label>
            @endif

        </details>
        @endif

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
                <button type="submit" class="btn" data-save wire:loading.attr="disabled">{{ $editing ? 'حفظ التعديلات' : 'حفظ' }}</button>
            </div>
        </div>
    </form>
</div>
