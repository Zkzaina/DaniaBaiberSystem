{{-- One line of «البنود والأسعار» (US-048b). $l: the BookingItem; $kid: a line inside a package («ضمن الباقة»). --}}
@php
    use App\Enums\LineType;
    use App\Livewire\Bookings\BookingPage;
    use App\Support\AmmanTime;
    use App\Support\SupplierItems;
    $at = fn ($d) => $d ? AmmanTime::date($d).' '.AmmanTime::time($d->format('H:i')) : '—';
    $isExternal = $l->line_type === LineType::ExternalItem;
    $nextStatus = $isExternal && SupplierItems::canMove($b, $l) ? SupplierItems::next($l) : null;
    $askConfirm = $isExternal && SupplierItems::canConfirm($b, $l);
@endphp
<div @class(['ln', 'kid' => $kid]) data-line="{{ $l->id }}">
    <div>
        <b>{{ $l->name_snapshot }}</b>
        @if ($kid)<span class="bd tg-pkg">ضمن الباقة</span>@endif
        @if ($l->price_edited)<span class="bd tg-price">سعر معدّل</span>@endif
        @if ($l->kosha_options)<div class="m" data-options>{{ $l->kosha_options }}</div>@endif
        @if ($l->notes)<div class="m">{{ $l->notes }}</div>@endif
        <div class="m">
            @if ($l->line_type === LineType::OtherRequest)
                المبلغ <b class="num">{{ money((int) $l->total_fils) }}</b>
            @else
                <span class="num">{{ $l->qty }} × {{ money((int) $l->unit_price_fils) }} = <b>{{ money((int) $l->total_fils) }}</b></span>
            @endif
        </div>
        @if ($isExternal)
            <div class="m">المورد: {{ $l->supplier?->name ?? '—' }} · التكلفة <span class="num">{{ money((int) $l->cost_fils * max(1, (int) $l->qty)) }}</span> · السعر على الزبون <span class="num">{{ money((int) $l->total_fils) }}</span></div>
            <div class="m">الاستلام {{ $at($l->supplier_receive_at) }} · الإرجاع {{ $at($l->supplier_return_at) }}</div>
            <div class="m">الحالة: <b data-ext-status>{{ BookingPage::EXTERNAL_STATUS[$l->supplier_return_status] ?? BookingPage::EXTERNAL_STATUS['ordered'] }}</b> · تأكيد المورد: <b data-supplier-ok>{{ $l->supplier_confirmed_at ? 'مؤكد' : 'غير مؤكد' }}</b></div>
        @elseif ($l->line_type === LineType::Product && $l->delivery_due_at)
            <div class="m">حسب الطلب · التسليم {{ AmmanTime::date($l->delivery_due_at) }}</div>
        @endif
        @if ($l->product_status)
            <div class="m">الحالة: <b data-product-status>{{ \App\Enums\ProductStatus::tryFrom($l->product_status)?->label() }}</b></div>
            @if (BookingPage::canAdvanceProduct($b, $l))
                <button type="button" class="btn sm o" data-advance-product wire:click="advanceProduct({{ $l->id }})">تغيير الحالة</button>
            @endif
        @endif
    </div>
    {{-- US-028, at the end of the line (prototype): #25 «تحديث الحالة» opens a menu with the next state only, saved at once; #26 «تأشير كمؤكد» --}}
    @if ($nextStatus || $askConfirm)
        <div class="ln-acts">
            @if ($nextStatus)
                <div class="rmenu-w" x-data="{ open: false, top: 0, left: 0,
                        toggle() { const r = $refs.btn.getBoundingClientRect(); this.top = r.bottom + 4; this.left = Math.max(8, Math.min(r.left, innerWidth - 228)); this.open = ! this.open; } }"
                     x-on:keydown.escape="open = false" x-on:click.outside="open = false" x-on:scroll.window="open = false" x-on:resize.window="open = false">
                    <button type="button" class="btn sm o" data-act="item-status" aria-haspopup="menu" :aria-expanded="open" x-ref="btn" x-on:click="toggle()">تحديث الحالة</button>
                    <div class="rmenu card" role="menu" x-show="open" x-cloak x-bind:style="`top:${top}px;left:${left}px`">
                        <button type="button" role="menuitem" data-save data-next="{{ $nextStatus }}" x-on:click="open = false; $wire.moveSupplierItem({{ $l->id }}, '{{ $nextStatus }}')"><x-icon name="check" /> {{ BookingPage::EXTERNAL_STATUS[$nextStatus] }}</button>
                    </div>
                </div>
            @endif
            @if ($askConfirm)
                <button type="button" class="btn sm o" data-save data-act="confirm-supplier" wire:click="confirmSupplier({{ $l->id }})" wire:loading.attr="disabled" wire:target="confirmSupplier">تأشير كمؤكد</button>
            @endif
        </div>
    @endif
</div>
