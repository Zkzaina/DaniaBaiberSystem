{{-- BKG-08 · إضافة بند أو تعديله (US-034-a), as the prototype: a window (a sheet on a phone) for a service or a kosha:
     the item, the kosha's options, the quantity, the unit price (CMP-07, changing it marks «سعر معدّل»), the note.
     W-101 warns when another booking holds the kosha at this time. «حذف البند» asks C-104 first. --}}
@php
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
                @if ($editing)
                    <div class="f"><div class="lbl">البند</div><div><b data-item-name>{{ $item?->name ?? $prefill['name'] ?? '—' }}</b></div></div>
                @else
                    <x-field name="item" label="{{ $isKosha ? 'الكوشة' : 'الخدمة' }}" required>
                        <select id="item" class="in" wire:change="pick($event.target.value)" data-item-select>
                            <option value="">اختاري…</option>
                            @foreach ($items as $it)
                                <option value="{{ $it->id }}" @selected((string) $itemId === (string) $it->id)>{{ $it->name }}@if ($it->priceFor((int) $branchId) !== null) · {{ Money::format($it->priceFor((int) $branchId)) }}@endif</option>
                            @endforeach
                        </select>
                    </x-field>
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

                @unless ($isKosha)
                    <x-field name="qty" label="الكمية" required>
                        <input id="qty" class="in num" type="number" min="1" step="1" inputmode="numeric" wire:model="qty" data-qty>
                    </x-field>
                @endunless

                <x-amount name="unit" label="سعر الوحدة" zero required wire:model="unit" data-unit-input />

                <div class="f" data-line-total>
                    <div class="lbl">الإجمالي</div>
                    <div class="num"><b>{{ Money::format($qtyValue * $unitValue) }}</b></div>
                </div>

                @if ($warning)
                    <div class="banner w" role="alert" data-w101><x-icon name="alert" /><span>{{ $warning }}</span></div>
                @endif

                <x-field name="note" label="ملاحظة البند" hint="مثل وقت الخدمة داخل الحفل.">
                    <textarea id="note" class="in" rows="2" maxlength="255" wire:model="note" aria-describedby="note-error"></textarea>
                </x-field>
            </form>

            <div class="mdl-f">
                <button type="button" class="btn" wire:click="save" wire:loading.attr="disabled" data-save data-ok>{{ $editing ? 'حفظ' : 'إضافة' }}</button>
                @if ($editing)
                    <button type="button" class="btn o" style="color:var(--err)" data-remove-line
                            x-on:click="Dania.confirm({ code: 'C-104', danger: true, vars: { 'الاسم': @js($item?->name ?? $prefill['name'] ?? '') }, then: () => $wire.remove() })">حذف البند</button>
                @endif
                <button type="button" class="btn o" wire:click="close" data-cancel>إلغاء</button>
            </div>
        </div>
    </div>
</div>
