{{-- BKG-06 · نموذج بيع منتجات (US-047): one page, the products sold, the payment and «إنهاء البيع الآن». --}}
<div x-data="{
        close() {
            const go = () => { Dania.markClean(); location.href = @js($backUrl); };
            Dania.isDirty() ? Dania.confirm({ code: 'C-001', title: 'تغييرات غير محفوظة', then: go }) : go();
        },
    }">
    <div class="fhd">
        <button type="button" class="ib" data-close aria-label="إغلاق دون حفظ" x-on:click="close()"><x-icon name="close" /></button>
        <h2>بيع منتجات</h2>
        <span></span>
    </div>

    <form class="bf" wire:submit="save" data-dirty-guard data-sale-form novalidate>
        <details class="card bsec on" open>
            <summary>الأساسيات</summary>
            <x-field name="branch_id" label="الفرع" required>
                <select id="branch_id" class="in" wire:model="branch_id">
                    @foreach ($branches as $br)
                        <option value="{{ $br->id }}">{{ $br->name }}</option>
                    @endforeach
                </select>
            </x-field>

            <livewire:customers.customer-picker wire:model.live="customer_id" />
                <livewire:customers.customer-form />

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
        </details>

        <details class="card bsec on" open>
            <summary>المنتجات</summary>

            {{-- The lines in groups, as the prototype (B.GROUPS.sale): each kind has its title and one «+» button on the same line. --}}
            <div id="lines" data-lines>
                @foreach ([
                    ['type' => 'product', 'title' => 'المنتجات', 'label' => 'منتج', 'attr' => 'data-add-product'],
                    ['type' => 'other_request', 'title' => 'طلبات أخرى', 'label' => 'طلب آخر', 'attr' => 'data-add-other'],
                    ['type' => \App\Support\BookingLines::EXTERNAL_PAYMENT, 'title' => 'مدفوعات خارجية', 'label' => 'مدفوع خارجي', 'attr' => 'data-add-payment'],
                ] as $g)
                    <div class="lgrp" data-group="{{ $g['type'] }}" @if ($loop->first) style="border:0;margin-top:0;padding-top:0" @endif>
                        <div class="hd">
                            <h4>{{ $g['title'] }}</h4>
                            <button type="button" class="btn sm o" {{ $g['attr'] }} wire:click="openLine('{{ $g['type'] }}')"><x-icon name="plus" /> {{ $g['label'] }}</button>
                        </div>
                        @forelse (array_filter($lineRows, fn ($row) => $row['kindValue'] === $g['type']) as $row)
                            <div class="pline" data-line="{{ $row['index'] }}">
                                <span class="grow">{{ $row['name'] }}</span>
                                <span class="num">@if ($row['kindValue'] === 'product') × {{ $row['qty'] }} @endif {{ $row['amount'] }}</span>
                                <button type="button" class="btn sm g" wire:click="openLine('{{ $row['kindValue'] }}', {{ $row['index'] }})">تعديل</button>
                                <button type="button" class="btn sm g" wire:click="removeLine({{ $row['index'] }})">حذف</button>
                            </div>
                        @empty
                            <p class="emptyl">لا يوجد.</p>
                        @endforelse
                    </div>
                @endforeach
            </div>
            @error('lines')<div class="ferr" role="alert" data-lines-error>{{ $message }}</div>@enderror

            @if ($lineWindow !== null)
                <livewire:bookings.line-editor :branch-id="(int) $branch_id" :kind="$lineWindow['kind']" :index="$lineWindow['index']" :prefill="$lineWindow['prefill']" :timing="[]" :held="$lineWindow['held']" :event-date="$sale_date" :key="'line-'.($lineWindow['index'] ?? 'new')" />
            @endif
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
            @endif

            @if ($showsComplete)
                <label class="check" data-complete-now>
                    <input type="checkbox" wire:model="complete_now">
                    <span>إنهاء البيع الآن</span>
                </label>
            @endif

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
                <button type="submit" class="btn" data-save wire:loading.attr="disabled">حفظ</button>
            </div>
        </div>
    </form>
</div>
