{{-- One line of BKG-03 step 2 (US-034-a, US-034-b): a service, a kosha, a stock item or a product, a package line (its
     contents follow it) or a content line («ضمن الباقة», price 0 until edited). $row: the form row, $index: its place in the
     form, $kid: a content line, $warning: W-101 for this line or null. «تعديل» opens BKG-08; the removal asks C-104 (a package
     takes its contents). A made-to-order product shows its delivery date. --}}
@php
    use App\Enums\LineType;
    use App\Support\BookingLines;
    use App\Support\Money;
    use Carbon\CarbonImmutable;
    $isPackage = $row['type'] === LineType::Package->value;
    $editable = in_array($row['type'], [LineType::Service->value, LineType::Kosha->value, LineType::InventoryItem->value, LineType::Product->value, LineType::ExternalItem->value, LineType::OtherRequest->value, BookingLines::EXTERNAL_PAYMENT], true);
    $isSupplierItem = $row['type'] === LineType::ExternalItem->value;
    $isPayment = $row['type'] === BookingLines::EXTERNAL_PAYMENT;
@endphp
<div @class(['ln', 'kid' => $kid]) data-form-line="{{ $index }}" wire:key="fl-{{ $row['uid'] }}">
    <div>
        <b>{{ $row['name'] }}</b>
        <span class="muted small"> · {{ BookingLines::TYPE_LABELS[$row['type']] ?? $row['type'] }}</span>
        @if ($kid)<span class="bd tg-pkg">ضمن الباقة</span>@endif
        @if ($row['edited'])<span class="bd tg-price">سعر معدّل</span>@endif
        @if ($row['options'])<div class="m" data-options>{{ $row['options'] }}</div>@endif
        @if ($row['note'])<div class="m">{{ $row['note'] }}</div>@endif
        @if (! empty($row['due']))<div class="m" data-due>موعد التسليم: <span class="num">{{ CarbonImmutable::parse($row['due'])->format('d/m/Y') }}</span></div>@endif
        @if ($isPayment)
            <div class="m" data-payment-line>الجهة المستفيدة: {{ $row['payee'] ?? '—' }} · تكلفة، لا تدخل في السعر المقترح</div>
        @elseif (! $isPackage)
            <div class="m"><span class="num">{{ $row['qty'] }} × {{ Money::number((int) $row['unit']) }} = <b>{{ Money::format(BookingLines::total($row)) }}</b></span></div>
        @endif
        @if ($isSupplierItem)
            <div class="m" data-supplier-line>المورد: {{ $row['supplier_name'] ?? '—' }} · التكلفة <span class="num">{{ Money::format((int) ($row['cost'] ?? 0) * max(1, (int) $row['qty'])) }}</span></div>
            <div class="m">الاستلام {{ ! empty($row['pickup']) ? CarbonImmutable::parse($row['pickup'])->format('d/m/Y H:i') : '—' }} · الإرجاع {{ ! empty($row['back']) ? CarbonImmutable::parse($row['back'])->format('d/m/Y H:i') : '—' }}</div>
            <div class="m">الحالة: <b data-ext-status>{{ \App\Livewire\Bookings\BookingPage::EXTERNAL_STATUS[$row['ext_status'] ?? 'ordered'] ?? 'مطلوب' }}</b></div>
        @endif
        @if ($warning)
            <div class="banner w" role="alert" data-w101><x-icon name="alert" /><span>{{ $warning }}</span></div>
        @endif
    </div>
    @unless ($editing)
    <div class="row" style="gap:6px">
        @if ($editable)
            <button type="button" class="btn sm o" data-act="edit-line" wire:click="openLine('{{ $row['type'] }}', {{ $index }})">تعديل</button>
        @endif
        <button type="button" class="btn sm o" style="color:var(--err)" data-act="remove-line"
                x-on:click="Dania.confirm({ code: 'C-104', danger: true, vars: { 'الاسم': @js($row['name']) }, then: () => $wire.removeLine({{ $index }}) })">{{ $isPackage ? 'إزالة الباقة' : 'حذف' }}</button>
    </div>
    @endunless
</div>
