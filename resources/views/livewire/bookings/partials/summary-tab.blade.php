{{-- BKG-07 «الملخص» (US-048a), as the prototype's PANE.sum: banners, details, ceremony elements and organisation
     (events), amounts with the profit and «التفاصيل» (#22), dates. --}}
@php
    use App\Enums\BookingStatus;
    use App\Enums\BookingType;
    use App\Livewire\Bookings\BookingPage;
    use App\Livewire\Bookings\BookingsPage;
    use App\Support\AmmanTime;
    use App\Support\BookingBalance;
    use App\Support\BookingProfit;
    $at = fn ($d) => $d ? AmmanTime::date($d).' '.AmmanTime::time($d->format('H:i')) : '—';
    $isEvent = $b->type === BookingType::Event;
@endphp
<div data-summary x-data="{ photo: null, profit: false }">
    @if ($b->status === BookingStatus::Cancelled)
        <div class="banner e" data-banner="cancelled"><x-icon name="alert" />
            <span>ملغى في {{ $at($b->cancelled_at) }} بواسطة {{ $b->canceller?->name ?? '—' }}. السبب: {{ $b->cancel_reason ?: '—' }}.
                @if ($creditMoved > 0) تحوّل {{ money($creditMoved) }} رصيداً للعميل.
                @elseif (! $b->customer_id) لا يوجد عميل على الحجز؛ المدفوع بقي إيراداً غير مسترد.
                @endif</span></div>
    @endif
    @if ($noActivePayment)
        <div class="banner w" data-banner="w105"><x-icon name="alert" /><span>{{ msg('W-105') }}</span></div>
    @endif
    @if ($b->status === BookingStatus::Postponed && ! $b->list_at)
        <div class="banner w" data-banner="postponed"><x-icon name="clock" /><span>الحجز مؤجل بلا موعد. حدّدي الموعد من «المزيد».</span></div>
    @endif
    @if ($b->status === BookingStatus::Draft)
        <div class="banner info" data-banner="draft"><x-icon name="alert" /><span>مسودة: لا رسائل ولا مهام ولا مستحقات حتى التأكيد بعربون.</span></div>
    @endif

    <dl class="sum">
        @if ($b->eventType)<dt>نوع المناسبة</dt><dd>{{ $b->eventType->name }}</dd>@endif
        <dt>التاريخ والوقت</dt><dd class="num">{{ BookingsPage::when($b) }}</dd>
        @if ($b->venue)<dt>المكان</dt><dd>{{ $b->venue }}</dd>@endif
        @if ($b->address && $isEvent)<dt>العنوان</dt><dd>{{ $b->address }}</dd>@endif
        @if ($b->map_url)<dt>رابط الخريطة</dt><dd><a href="{{ $b->map_url }}" target="_blank" rel="noopener" dir="ltr" class="lnk">{{ $b->map_url }}</a></dd>@endif
        @if (in_array($b->type, [BookingType::Rental, BookingType::Sale], true))
            <dt>طريقة التسليم</dt><dd>{{ $b->delivery_method === 'delivery' ? 'توصيل — '.$b->delivery_address : 'استلام من الفرع' }}</dd>
        @endif
        @if ($isEvent || $b->transport_type)<dt>المواصلات</dt><dd data-transport-summary>{{ $transport }}</dd>@endif
        <dt>الملاحظات</dt><dd>{{ $b->notes ?: '—' }}</dd>
        @if ($photos->isNotEmpty())
            <dt>الصور</dt>
            <dd><div class="ph-mini" data-photos>
                @foreach ($photos as $i => $p)
                    <button type="button" data-photo="{{ $i }}" aria-label="صورة {{ $i + 1 }}" style="background-image:url('{{ $p->url() }}')" x-on:click="photo = @js($p->url())"></button>
                @endforeach
            </div></dd>
        @endif
    </dl>

    @if ($isEvent)
        <h4>عناصر الحفل</h4>
        @if ($b->contractElements->isNotEmpty())
            <dl class="sum" data-elements>
                @foreach ($b->contractElements->sortBy('sort') as $e)
                    <dt>{{ $e->element?->name }}</dt><dd>{{ $e->value ?: '—' }}</dd>
                @endforeach
            </dl>
        @else
            <p class="muted small">لم تُدخل عناصر. تظهر كلها «لا ينطبق» في العقد.</p>
        @endif

        <h4>التنظيمات</h4>
        @if ($org && ($org->values->isNotEmpty() || filled($org->time_text)))
            <dl class="sum" data-org>
                <dt>الوقت</dt><dd style="white-space:pre-line">{{ $org->time_text }}</dd>
                @foreach ($org->values as $v)
                    <dt>{{ $v->category?->name }}</dt><dd style="white-space:pre-line">{{ $v->value }}</dd>
                @endforeach
            </dl>
        @else
            <p class="muted small">لم تُعبّأ التنظيمات بعد.</p>
        @endif
        <a class="btn sm o" data-act="org" href="{{ route('org01', $b->id) }}">فتح التنظيمات</a>
    @endif

    <h4>المبالغ</h4>
    <dl class="sum" data-amounts>
        @if ($b->type !== BookingType::Henna)<dt>السعر المقترح</dt><dd class="num" data-amount="suggested">{{ money($suggested) }}</dd>@endif
        <dt>السعر النهائي</dt><dd class="num" data-amount="final">{{ money((int) $b->final_price_fils) }}</dd>
        <dt>الغرامات</dt><dd class="num" data-amount="fines">{{ money($profit['fines']) }}</dd>
        <dt>المدفوع</dt><dd class="num" data-amount="paid">{{ money($paid) }}</dd>
        <dt>المتبقي</dt><dd class="num" data-amount="remaining">{{ BookingBalance::remainingText($b, $remaining) }}</dd>
        @if (in_array($b->type, [BookingType::Event, BookingType::Rental], true))
            <dt>التأمين</dt><dd data-amount="security">{{ $deposit ? money((int) $deposit->amount_fils).' · '.$deposit->type->label().' · '.BookingPage::depositState($deposit) : 'لا يوجد' }}</dd>
        @endif
        {{-- a cancelled booking has no profit to show: «—», with no «التفاصيل» (BookingProfit::shown) --}}
        <dt>الربح</dt>
        <dd><b class="num" data-amount="profit">{{ BookingProfit::text($b, $profit['total']) }}</b>
            @if (BookingProfit::shown($b))
                <button type="button" class="btn sm g" data-act="profit" x-on:click="profit = true">التفاصيل</button>
            @endif
        </dd>
    </dl>

    <h4>التواريخ</h4>
    <dl class="sum" data-dates>
        <dt>أُنشئ</dt><dd>{{ $at($b->created_at?->setTimezone(AmmanTime::ZONE)) }} — {{ $b->creator?->name ?? '—' }}</dd>
        @if ($confirmedAt)<dt>أُكّد</dt><dd class="num">{{ AmmanTime::date($confirmedAt) }}</dd>@endif
        @if ($b->delivered_at)<dt>سُلّمت الأغراض</dt><dd>{{ $at($b->delivered_at) }} — {{ $b->deliverer?->name ?? '—' }}</dd>@endif
        @if ($b->collected_at)<dt>استُلمت الأغراض</dt><dd>{{ $at($b->collected_at) }} — {{ $b->collector?->name ?? '—' }}</dd>@endif
        @if ($b->completed_at)<dt>أُنهي</dt><dd>{{ $at($b->completed_at) }}</dd>@endif
        @if ($b->cancelled_at)<dt>أُلغي</dt><dd>{{ $at($b->cancelled_at) }} — {{ $b->cancel_reason }}</dd>@endif
        @if ($b->postponed_at)<dt>أُجّل</dt><dd data-postponed-at>{{ $at($b->postponed_at) }}@if ($b->postponed_from) — الموعد السابق: {{ AmmanTime::date($b->postponed_from) }}@endif</dd>@endif
        @if ($b->postpone_reason)<dt>سبب التأجيل</dt><dd>{{ $b->postpone_reason }}</dd>@endif
    </dl>

    {{-- #21: the photo in full, with «×» --}}
    <div class="ov" x-show="photo" x-cloak x-on:keydown.escape.window="photo = null" x-on:click.self="photo = null" data-photo-view>
        <div class="mdl" role="dialog" aria-modal="true" aria-label="صورة">
            <div class="mdl-h"><h2>صورة</h2><button type="button" class="ib" aria-label="إغلاق" x-on:click="photo = null"><x-icon name="close" /></button></div>
            <div class="mdl-b"><img :src="photo" alt="" style="width:100%;border-radius:10px"></div>
        </div>
    </div>

    {{-- #22: the profit formula (BR-084, BR-198); the security stays outside (OQ-01). Not for a cancelled booking --}}
    @if (BookingProfit::shown($b))
    <div class="ov" x-show="profit" x-cloak x-on:keydown.escape.window="profit = false" x-on:click.self="profit = false" data-profit>
        <div class="mdl" role="dialog" aria-modal="true" aria-label="تفصيل الربح">
            <div class="mdl-h"><h2>تفصيل الربح</h2><button type="button" class="ib" aria-label="إغلاق" x-on:click="profit = false"><x-icon name="close" /></button></div>
            <div class="mdl-b">
                <dl class="sum">
                    <dt>السعر النهائي</dt><dd class="num">{{ money($profit['price']) }}</dd>
                    <dt>+ الغرامات</dt><dd class="num">{{ money($profit['fines']) }}</dd>
                    <dt>− مستحقات الفريق</dt><dd class="num">{{ money($profit['team']) }}</dd>
                    <dt>− المدفوعات الخارجية</dt><dd class="num">{{ money($profit['extpay']) }}</dd>
                    <dt>− تكلفة المخزون الخارجي</dt><dd class="num">{{ money($profit['ext']) }}</dd>
                    <dt>− تكلفة المنتجات</dt><dd class="num">{{ money($profit['prod']) }}</dd>
                    <dt>− خصم نقاط الولاء</dt><dd class="num">{{ money($profit['pts']) }}</dd>
                    <dt><b>= الربح</b></dt><dd class="num"><b>{{ money($profit['total']) }}</b></dd>
                </dl>
                <p class="hint" style="margin-top:8px">التأمين خارج الربح (BR-084). قيمة النقاط المستبدلة خصم من الربح (BR-198).</p>
            </div>
            <div class="mdl-f"><button type="button" class="btn o" x-on:click="profit = false">إغلاق</button></div>
        </div>
    </div>
    @endif
</div>
