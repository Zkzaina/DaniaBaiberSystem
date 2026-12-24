{{-- The booking card of «يومي» (DSH-02, US-063), as the prototype's SCR.bkCard: time, type and event, customer, venue,
     what to prepare (the kosha and its options, the prep task, the supplier stock to collect), team, remaining and tags,
     with «اتصال», «واتساب», «الخريطة», «تسجيل دفعة» and «فتح الحجز». The whole card opens BKG-07.
     Read the bookings with App\Support\BookingAgenda::withCard(). Usage: <x-booking-card :b="$b" /> --}}
@props(['b'])
@php
    use App\Enums\BookingType;
    use App\Enums\LineType;
    use App\Livewire\Bookings\BookingsPage;
    use App\Support\AmmanTime;
    use App\Support\Phone;
    $isRental = $b->type === BookingType::Rental;
    $time = $isRental ? ($b->delivery_at ?? $b->starts_at) : $b->starts_at;
    $remaining = (int) $b->remaining_fils;
    $tags = BookingsPage::tags($b);
    $url = route('bkg07', $b->id);

    $what = [];
    foreach ($b->items->where('line_type', LineType::Kosha) as $line) {
        $options = trim(preg_replace('/\s*\R\s*/u', '، ', (string) $line->kosha_options));
        $what[] = $line->name_snapshot.($options === '' ? '' : ' ('.$options.')');
    }
    if ($prep = $b->warehouseTasks->first()) {
        $what[] = 'التجهيز: '.$prep->status->label().($prep->is_modified ? ' (معدّلة)' : '');
    }
    foreach ($b->items->where('line_type', LineType::ExternalItem) as $line) {
        // «مطلوب» until the supplier hands it over (BR-068); a line with no state yet is «مطلوب» too, as in BKG-07
        if (in_array($line->supplier_return_status, [null, 'ordered'], true)) {
            $what[] = 'استلام من المورد: '.$line->name_snapshot.($line->qty > 1 ? ' × '.$line->qty : '');
        }
    }
@endphp
<article {{ $attributes->class(['card', 'bk']) }} data-bk="{{ $b->id }}" tabindex="0"
         x-data x-on:click="location.href = @js($url)" x-on:keydown.enter.self="location.href = @js($url)">
    <div class="row">
        <span class="t" data-time>{{ $isRental ? 'تسليم ' : '' }}<span class="num">{{ $time ? AmmanTime::time($time->format('H:i')) : '—' }}</span></span>
        <span class="grow"><b>{{ $b->type->label() }}{{ $b->eventType ? ' · '.$b->eventType->name : '' }}</b><br>
            <span class="small muted"><span class="num">{{ $b->number }}</span> · <span class="num">{{ AmmanTime::date($b->list_at) }}</span></span></span>
        <x-badge :status="$b->status->value" />
    </div>
    <div data-who><b>{{ BookingsPage::customerName($b) }}</b>@if ($b->venue)<span class="muted"> · {{ $b->venue }}</span>@endif</div>
    @if ($what)
        <div class="small" data-what>{{ implode(' · ', $what) }}</div>
    @endif
    @if ($b->type === BookingType::Event)
        <div class="small muted" data-team>الفريق: {{ $b->assignments_count }} معيّن، {{ $b->unconfirmed_team_count }} غير مؤكد</div>
    @endif
    @if ($remaining > 0)
        <div class="small" data-remaining>المتبقي المطلوب تحصيله: <b class="num" style="color:var(--wine)">{{ money($remaining) }}</b></div>
    @endif
    @if ($tags)
        <div class="chips" data-tags>@foreach ($tags as $tag)<x-badge group="tag" :status="$tag" /> @endforeach</div>
    @endif
    <div class="bk-acts" x-on:click.stop>
        @if ($b->customer?->phone)
            <a class="btn sm o" data-call href="{{ Phone::telHref($b->customer->phone) }}"><x-icon name="phone" /> اتصال</a>
            <a class="btn sm o" data-wa href="{{ Phone::whatsappHref($b->customer->whatsapp ?: $b->customer->phone) }}" target="_blank" rel="noopener"><x-icon name="wa" /> واتساب</a>
        @endif
        @if ($b->map_url)
            <a class="btn sm o" data-map href="{{ $b->map_url }}" target="_blank" rel="noopener"><x-icon name="map" /> الخريطة</a>
        @endif
        @if ($remaining > 0)
            <a class="btn sm" data-pay href="{{ route('bkg10', $b->id) }}">تسجيل دفعة</a>
        @endif
        <a class="btn sm g" data-open href="{{ $url }}">فتح الحجز ←</a>
    </div>
</article>
