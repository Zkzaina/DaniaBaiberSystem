{{-- One line of «البنود والأسعار» (US-048b). $l: the BookingItem; $kid: a line inside a package («ضمن الباقة»). --}}
@php
    use App\Enums\LineType;
    use App\Livewire\Bookings\BookingPage;
    use App\Support\AmmanTime;
    $at = fn ($d) => $d ? AmmanTime::date($d).' '.AmmanTime::time($d->format('H:i')) : '—';
    $isExternal = $l->line_type === LineType::ExternalItem;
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
</div>
