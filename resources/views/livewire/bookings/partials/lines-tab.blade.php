{{-- BKG-07 «البنود والأسعار» (US-048b), as the prototype's PANE.lines: the lines in their groups (BKG-03 field 13),
     each with name, options, qty × unit price = total, «ضمن الباقة» and «سعر معدّل»; the external stock details
     (BR-068, BR-162); the made-to-order delivery date (BR-066); the external payments with their FIN-02 status;
     then the totals. W-101 (clash) comes with the line stories; the line actions are theirs too. --}}
@php
    use App\Enums\BookingType;
    use App\Enums\LineType;
    use App\Livewire\Bookings\BookingPage;
    use App\Livewire\Bookings\BookingsPage;
    use App\Support\AmmanTime;
    use App\Support\BookingProfit;
    $at = fn ($d) => $d ? AmmanTime::date($d).' '.AmmanTime::time($d->format('H:i')) : '—';
    $edit = BookingPage::can($b, 'edit') && $b->type !== BookingType::Henna ? BookingsPage::editUrl($b) : null;
@endphp
<div data-lines>
    <div class="row" style="justify-content:space-between;margin-bottom:6px">
        <b>البنود</b>
        @if ($edit)
            <a class="btn sm o" data-act="editlines" href="{{ $edit }}"><x-icon name="doc" /> تعديل البنود</a>
        @endif
    </div>

    @if (! $groups)
        <p class="muted" data-empty>لا توجد بنود.</p>
    @else
        @foreach ($groups as $g)
            <div class="lgrp" data-group="{{ $g['key'] }}">
                <div class="hd"><h4>{{ $g['label'] }}</h4></div>
                @foreach ($g['lines'] as $l)
                    @include('livewire.bookings.partials.line-row', ['l' => $l, 'kid' => false])
                    @foreach ($children->get($l->id, collect()) as $c)
                        @include('livewire.bookings.partials.line-row', ['l' => $c, 'kid' => true])
                    @endforeach
                @endforeach
            </div>
        @endforeach
    @endif

    @if ($externalPayments->isNotEmpty() || $plannedPayments->isNotEmpty())
        <div class="lgrp" data-group="external_payment">
            <div class="hd"><h4>مدفوعات خارجية</h4></div>
            @foreach ($externalPayments as $p)
                <div class="ln" data-extpay="{{ $p->id }}">
                    <div><b>{{ $p->description ?: '—' }}</b>
                        <div class="m"><b class="num">{{ money($p->amount_fils) }}</b> · تكلفة لا تدخل في المقترح</div>
                        <div class="m">الحالة في المدفوعات: <b>{{ __('statuses.payable.'.$p->status->value) }}</b></div>
                    </div>
                </div>
            @endforeach
            @foreach ($plannedPayments as $p)
                <div class="ln" data-extpay-planned="{{ $p->id }}">
                    <div><b>{{ $p->name }}</b>
                        <div class="m"><b class="num">{{ money((int) $p->amount_fils) }}</b> · تكلفة لا تدخل في المقترح</div>
                        <div class="m">{{ $p->payee ? $p->payee.' · ' : '' }}الحالة في المدفوعات: <b>تُنشأ عند التأكيد</b></div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="sep"></div>
    <dl class="sum" data-line-totals>
        @if ($b->type !== BookingType::Henna)<dt>السعر المقترح</dt><dd class="num" data-amount="suggested">{{ money($suggested) }}</dd>@endif
        <dt>السعر النهائي</dt><dd class="num" data-amount="final">{{ money((int) $b->final_price_fils) }}</dd>
        {{-- «—» for a cancelled booking (BookingProfit::shown) --}}
        <dt>الربح</dt><dd class="num" data-amount="profit">{{ BookingProfit::text($b, $profit['total']) }}</dd>
    </dl>
</div>
