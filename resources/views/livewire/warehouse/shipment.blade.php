{{-- WH-05 · استلام شحنة (US-059), as the prototype: the shipment's number and supplier, its state, the items with the ordered
     quantity (no price), then the photos, the note and the confirmation. «تأكيد الاستلام» shows only after the first photo (BR-065). --}}
@php
    use App\Enums\PurchaseStatus;
    use App\Support\AmmanTime;

    $live = $purchase->status === PurchaseStatus::Awaiting;
@endphp
<div data-shipment="{{ $purchase->id }}">
    <div class="ph">
        <a class="ib" href="{{ route('wh04') }}" aria-label="رجوع" data-shipments><x-icon name="back" /></a>
        <h2>شحنة <bdi class="num" dir="ltr">{{ $purchase->number }}</bdi> — {{ $purchase->supplier?->name ?? '—' }}</h2>
    </div>
    <div class="row" style="margin-bottom:12px">
        <span class="bd {{ $purchase->status->badge() }}" data-shipment-status="{{ $purchase->status->value }}">{{ $purchase->status->shipmentLabel() }}</span>
        @if ($purchase->isLate())<x-badge group="tag" status="late" />@endif
        <span class="grow"></span>
        <span class="small muted" data-expected>المتوقع <span class="num">{{ AmmanTime::date($purchase->expected_date) }}</span></span>
    </div>

    @if ($purchase->status === PurchaseStatus::Cancelled)
        <div class="banner e" data-state><x-icon name="alert" /><span>أُلغيت هذه الشحنة.</span></div>
    @elseif (! $live)
        <div class="banner info" data-state><x-icon name="check" /><span>{{ $purchase->status->shipmentLabel() }} — استلمها {{ $purchase->receiver?->name ?? '—' }} في <span class="num">{{ $purchase->received_at ? AmmanTime::dateTime($purchase->received_at) : '—' }}</span></span></div>
    @endif

    <section class="card fsec">
        <h3>الأغراض</h3>
        <div class="wlist" data-items>
            @forelse ($purchase->lines as $line)
                @php($thumb = $thumbs[$line->product_id] ?? null)
                <div class="row" wire:key="line-{{ $line->id }}">
                    <span @class(['thumb', 'big', 'pic' => $thumb]) @if ($thumb) style="background-image:url('{{ route('media.show', $thumb->id) }}')" @endif aria-hidden="true"></span>
                    <span class="grow"><b>{{ $line->product?->name ?? '—' }}</b><br><span class="small muted">الكمية المطلوبة</span> <b class="num">{{ $line->qty }}</b></span>
                </div>
            @empty
                <p class="muted">—</p>
            @endforelse
        </div>
        @if ($purchase->notes)<p class="small" style="margin-top:8px" data-order-note><b>ملاحظة الطلب:</b> {{ $purchase->notes }}</p>@endif
    </section>

    @include('livewire.warehouse.partials.proof', [
        'live' => $live,
        'photosTitle' => 'صور الاستلام',
        'photosHint' => null,
        'saved' => $purchase->photos,
        'savedNote' => $purchase->wh_note,
        'noteHint' => 'تظهر في إشعار الاستلام.',
        'bar' => $live && $purchase->photos->isNotEmpty(),
        'ok' => 'تأكيد الاستلام',
        'ask' => 'C-502',
        'wait' => null,
    ])
</div>
