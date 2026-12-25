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
        <section class="card bsec on">
            <x-field name="branch_id" label="الفرع" required>
                <select id="branch_id" class="in" wire:model="branch_id">
                    @foreach ($branches as $br)
                        <option value="{{ $br->id }}">{{ $br->name }}</option>
                    @endforeach
                </select>
            </x-field>

            <livewire:customers.customer-picker wire:model.live="customer_id" />

            <x-date name="sale_date" label="تاريخ البيع" required wire:model="sale_date" />

            <x-field name="delivery_method" label="طريقة التسليم">
                <select id="delivery_method" class="in" wire:model.live="delivery_method">
                    <option value="pickup">استلام من الفرع</option>
                    <option value="delivery">توصيل</option>
                </select>
            </x-field>

            @if ($delivery_method === 'delivery')
                <x-field name="address" label="العنوان" required>
                    <input id="address" class="in" maxlength="300" wire:model="address">
                </x-field>
            @endif
        </section>

        <section class="card bsec on" aria-labelledby="lines-title">
            <div class="hd"><h3 id="lines-title">البنود</h3></div>

            <div id="lines" data-lines>
                @forelse ($lineRows as $row)
                    <div class="pline" data-line="{{ $row['index'] }}">
                        <span>{{ $row['name'] }} <span class="muted">({{ $row['kind'] }})</span></span>
                        <span class="num">@if ($row['kindValue'] === 'product') × {{ $row['qty'] }} @endif {{ $row['amount'] }}</span>
                        <button type="button" class="btn o" wire:click="openLine('{{ $row['kindValue'] }}', {{ $row['index'] }})">تعديل</button>
                        <button type="button" class="btn o" wire:click="removeLine({{ $row['index'] }})">حذف</button>
                    </div>
                @empty
                    <p class="hint">لا توجد بنود بعد.</p>
                @endforelse
            </div>
            @error('lines')<div class="ferr" role="alert" data-lines-error>{{ $message }}</div>@enderror

            <button type="button" class="btn o" wire:click="openLine('product')" data-add-product>+ منتج</button>
            <button type="button" class="btn o" wire:click="openLine('other_request')" data-add-other>+ طلب آخر</button>
            <button type="button" class="btn o" wire:click="openLine('external_payment')" data-add-payment>+ مدفوع خارجي</button>

            @if ($lineWindow !== null)
                <livewire:bookings.line-editor :branch-id="(int) $branch_id" :kind="$lineWindow['kind']" :index="$lineWindow['index']" :prefill="$lineWindow['prefill']" :timing="[]" :held="$lineWindow['held']" :event-date="$sale_date" :key="'line-'.($lineWindow['index'] ?? 'new')" />
            @endif
        </section>

        <section class="card bsec on">
            <dl class="sum" data-amounts>
                <dt>السعر المقترح</dt><dd class="num" data-suggested>{{ $suggestedText }}</dd>
            </dl>
            <x-amount name="final_price" label="السعر النهائي" required wire:model.live.blur="final_price" />
            @if ($finalDiff)
                <p class="small" data-final-diff>{{ $finalDiff }}</p>
            @endif
            @if ($differs)
                <button type="button" class="btn sm o" data-act="accept-suggested" wire:click="acceptSuggested">اعتماد السعر المقترح</button>
            @endif

            <x-amount name="paid_now" label="المدفوع الآن" wire:model.live.blur="paid_now" />

            @if ($paid_now !== '')
                <x-field name="pay_method" label="طريقة الدفع">
                    <select id="pay_method" class="in" wire:model.live="pay_method">
                        @foreach ($methods as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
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
                <label class="ck" data-complete-now>
                    <input type="checkbox" wire:model="complete_now">
                    <span>إنهاء البيع الآن</span>
                </label>
            @endif

            <x-field name="notes" label="ملاحظات">
                <textarea id="notes" class="in" rows="3" maxlength="1000" wire:model="notes"></textarea>
            </x-field>
        </section>

        <div class="fbar">
            <div class="btns">
                <button type="submit" class="btn" data-save wire:loading.attr="disabled">حفظ</button>
            </div>
        </div>
    </form>
</div>
