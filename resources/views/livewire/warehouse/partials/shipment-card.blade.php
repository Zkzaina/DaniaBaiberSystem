{{-- A WH-04 card (US-059): the shipment's number, supplier, number of lines, expected date, status and the tag «متأخرة».
     Nothing else is read for it: no price, cost or total (BR-004). --}}
@php
    use App\Support\AmmanTime;
@endphp
<a class="wcard" href="{{ route('wh05', $p->id) }}" data-shipment="{{ $p->id }}" wire:key="{{ $key }}">
    <span class="grow">
        <b class="num" dir="ltr">{{ $p->number }}</b><br>
        <span class="small">{{ $p->supplier?->name ?? '—' }}</span><br>
        <span class="small muted"><span class="num">{{ $p->lines_count }}</span> أصناف · <span class="num">{{ AmmanTime::date($p->expected_date) }}</span></span>
    </span>
    <span class="col">
        <span class="bd {{ $p->status->badge() }}" data-shipment-status="{{ $p->status->value }}">{{ $p->status->shipmentLabel() }}</span>
        @if ($p->isLate())
            <x-badge group="tag" status="late" />
        @endif
    </span>
</a>
