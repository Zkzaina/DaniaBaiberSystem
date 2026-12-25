{{-- BKG-08 · إضافة بند أو تعديله (US-034-a, US-034-b, US-034-c), as the prototype: a window (a sheet on a phone) for a service,
     a kosha, a stock item, a product or a supplier item («غرض من مورد»): the item, the kosha's options, the quantity, the
     unit price (CMP-07, changing it marks «سعر معدّل»), the product type and the delivery date of a made-to-order product,
     the note. A supplier item has the supplier (field 10, «+ مورد جديد»), its name (11), its cost to the supplier (12), the
     customer's price (5) and the pickup and return times (13, 14).
     W-101 warns when another booking holds a kosha or a stock item at this time; E-109 blocks a ready product above stock.
     «حذف البند» asks C-104 first. An other request and an external payment (US-034-d, BKG-08 fields 15–17) have a name, an
     amount and, for an external payment, the payee; no quantity and no note. --}}
@php
    use App\Models\InventoryItem;
    use App\Models\Product;
    use App\Support\Money;
    $qtyValue = max(1, (int) $qty);
    $unitValue = Money::parse($unit) ?? 0;
@endphp
<div x-data x-on:keydown.escape.window="$wire.close()">
    <div class="ov sheet" x-on:click.self="$wire.close()">
        <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="line-title" data-line-window>
            <div class="mdl-h">
                <h2 id="line-title">{{ $editing ? 'تعديل البند' : $title }}</h2>
                <button type="button" class="ib" aria-label="إغلاق" wire:click="close" data-close><x-icon name="close" /></button>
            </div>

            <form class="mdl-b" data-dirty-guard wire:submit.prevent="save" data-line-form>
                @if ($isAmount)
                    <x-field name="extName" label="الاسم" required>
                        <input id="extName" class="in" type="text" maxlength="100" wire:model="extName" data-amount-name>
                    </x-field>
                    @if ($isPayment)
                        <x-field name="payee" label="الجهة المستفيدة">
                            <input id="payee" class="in" type="text" maxlength="100" wire:model="payee" data-payee>
                        </x-field>
                    @endif
                @elseif ($isExternal)
                    <x-field name="supplier" label="المورد" required>
                        <div class="row" style="gap:6px">
                            <select id="supplier" class="in grow" wire:model="supplierId" data-supplier-select>
                                <option value="">اختاري المورد…</option>
                                @foreach ($supplierChoices as $s)
                                    <option value="{{ $s->id }}">{{ $s->name }}</option>
                                @endforeach
                            </select>
                            <button type="button" class="btn o" data-newsup x-data x-on:click="Livewire.dispatch('open-supplier-form', { short: true, picker: 'line' })">+ مورد جديد</button>
                        </div>
                    </x-field>
                    <x-field name="extName" label="اسم الغرض" required>
                        <input id="extName" class="in" type="text" maxlength="100" list="ext-names" wire:model="extName" data-ext-name>
                        <datalist id="ext-names">
                            @foreach ($nameSuggestions as $suggestion)
                                <option value="{{ $suggestion }}">
                            @endforeach
                        </datalist>
                    </x-field>
                @elseif ($editing)
                    <div class="f"><div class="lbl">البند</div><div><b data-item-name>{{ $itemName }}</b></div></div>
                @else
                    <x-field name="item" label="{{ $itemLabel }}" required>
                        <select id="item" class="in" wire:change="pick($event.target.value)" data-item-select>
                            <option value="">اختاري…</option>
                            @foreach ($items as $it)
                                <option value="{{ $it->id }}" @selected((string) $itemId === (string) $it->id)>{{ $it->name }}@if ($it->priceFor((int) $branchId) !== null) · {{ Money::format($it->priceFor((int) $branchId)) }}@endif @if ($it instanceof Product && ! $it->isReady()) · حسب الطلب @elseif ($it instanceof Product || $it instanceof InventoryItem) · المتوفر {{ $it->quantity }} @endif</option>
                            @endforeach
                        </select>
                    </x-field>
                @endif

                @if ($isProduct)
                    <div class="f" data-product-kind><div class="lbl">نوع المنتج</div><div>{{ $item->kind->label() }}</div></div>
                @endif

                @if ($isKosha && $groups)
                    @foreach ($groups as $group => $options)
                        <x-field name="choices.{{ $group }}" label="{{ $group }}">
                            <select id="opt-{{ $loop->index }}" class="in" wire:model="choices.{{ $group }}" data-option="{{ $group }}">
                                <option value="">بدون</option>
                                @foreach ($options as $opt)
                                    <option value="{{ $opt }}">{{ $opt }}</option>
                                @endforeach
                            </select>
                        </x-field>
                    @endforeach
                @endif

                @unless ($isKosha || $isAmount)
                    <x-field name="qty" label="الكمية" required>
                        <input id="qty" class="in num" type="number" min="1" step="1" inputmode="numeric" wire:model="qty" data-qty>
                    </x-field>
                @endunless

                @if ($isExternal)
                    <x-amount name="unitCost" label="تكلفة الوحدة للمورد" zero required wire:model="unitCost" data-cost-input />
                @endif

                <x-amount name="unit" label="{{ $isExternal ? 'سعر الوحدة للزبون' : ($isAmount ? 'المبلغ' : 'سعر الوحدة') }}" :zero="! $isPayment" required wire:model="unit" data-unit-input />

                @if ($isExternal)
                    <div class="g2">
                        <x-date name="pickup" label="موعد الاستلام من المورد" wire:model="pickup" />
                        <x-time name="pickupTime" label="وقت الاستلام" wire:model="pickupTime" />
                    </div>
                    <div class="g2">
                        <x-date name="back" label="موعد الإرجاع للمورد" wire:model="back" />
                        <x-time name="backTime" label="وقت الإرجاع" wire:model="backTime" />
                    </div>
                @endif

                @if ($madeToOrder)
                    <x-date name="due" label="موعد التسليم" required wire:model="due" />
                @endif

                <div class="f" data-line-total>
                    <div class="lbl">الإجمالي</div>
                    <div class="num"><b>{{ Money::format($qtyValue * $unitValue) }}</b></div>
                </div>

                @if ($warning)
                    <div class="banner w" role="alert" data-w101><x-icon name="alert" /><span>{{ $warning }}</span></div>
                @endif

                @unless ($isAmount)
                    <x-field name="note" label="ملاحظة البند" hint="مثل وقت الخدمة داخل الحفل.">
                        <textarea id="note" class="in" rows="2" maxlength="255" wire:model="note" aria-describedby="note-error"></textarea>
                    </x-field>
                @endunless
            </form>

            <div class="mdl-f">
                <button type="button" class="btn" wire:click="save" wire:loading.attr="disabled" data-save data-ok>{{ $editing ? 'حفظ' : 'إضافة' }}</button>
                @if ($editing)
                    <button type="button" class="btn o" style="color:var(--err)" data-remove-line
                            x-on:click="Dania.confirm({ code: 'C-104', danger: true, vars: { 'الاسم': @js($itemName) }, then: () => $wire.remove() })">حذف البند</button>
                @endif
                <button type="button" class="btn o" wire:click="close" data-cancel>إلغاء</button>
            </div>
        </div>
    </div>
</div>
