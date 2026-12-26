{{-- REV-02 · تفاصيل تقييم (US-070): a window over REV-01. The name, phone and event type are as the customer typed them; the
     booking's value shows beside them when it differs. Read only (A-87). --}}
@php
    use App\Support\AmmanTime;
    use App\Support\Phone;
    use App\Support\ReviewIndicators;
    $b = $r->booking;
    $bookingPhone = $b?->customer?->phone;
    $differs = [
        'name' => $b?->customer?->name !== null && $r->name !== null && $r->name !== $b->customer->name,
        'phone' => $r->phone !== null && $bookingPhone !== null && $r->phone !== $bookingPhone,
        'type' => $r->event_type_id !== null && $b?->event_type_id !== $r->event_type_id,
    ];
@endphp
<div x-data x-on:keydown.escape.window="$wire.hide()">
    <div class="ov sheet" x-on:click.self="$wire.hide()">
        <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="rev-title" data-review-window>
            <div class="mdl-h">
                <h2 id="rev-title">تفاصيل تقييم</h2>
                <button type="button" class="ib" aria-label="إغلاق" wire:click="hide" data-close><x-icon name="close" /></button>
            </div>

            <div class="mdl-b">
                <p class="row" style="flex-wrap:wrap;margin:0">
                    <span class="rvs-stars" aria-hidden="true">{{ ReviewIndicators::stars($r->stars) }}</span>
                    <b class="num" data-stars-count>{{ $r->stars }} من 5</b>
                    <span class="grow"></span>
                    <span class="small muted num">{{ AmmanTime::dateTime($r->submitted_at) }}</span>
                </p>

                <dl class="rv-facts">
                    <div>
                        <dt>اسم العميل</dt>
                        <dd data-entered-name>
                            {{ $r->name ?: '—' }}
                            @if ($differs['name'])<span class="small muted"> · في الحجز: {{ $b->customer->name }}</span>@endif
                        </dd>
                    </div>
                    <div>
                        <dt>رقم الهاتف</dt>
                        <dd>
                            @if ($r->phone)
                                <x-phone-links :number="$r->phone" />
                            @else
                                —
                            @endif
                            @if ($differs['phone'])<span class="small muted"> · في الحجز: <span class="num" dir="ltr">{{ Phone::format($bookingPhone) }}</span></span>@endif
                        </dd>
                    </div>
                    <div>
                        <dt>نوع المناسبة</dt>
                        <dd>
                            {{ $r->eventType?->name ?? '—' }}
                            @if ($differs['type'])<span class="small muted"> · في الحجز: {{ $b?->eventType?->name ?? '—' }}</span>@endif
                        </dd>
                    </div>
                    <div>
                        <dt>الملاحظات</dt>
                        <dd class="rv-comment" data-comment>{{ $r->comment ?: '—' }}</dd>
                    </div>
                </dl>

                @if ($b)
                    <dl class="rv-facts" style="border-top:1px solid var(--line);padding-top:10px">
                        <div><dt>رقم الحجز</dt><dd class="num" dir="ltr">{{ $b->number }}</dd></div>
                        <div><dt>تاريخ المناسبة</dt><dd class="num">{{ $b->event_date ? AmmanTime::date($b->event_date) : '—' }}</dd></div>
                        <div><dt>الفرع</dt><dd>{{ $b->branch?->name ?? '—' }}</dd></div>
                        <div><dt>الموظفة المسؤولة</dt><dd>{{ $b->responsible?->name ?? '—' }}</dd></div>
                    </dl>
                @else
                    <p class="infobox" data-missing>{{ msg('E-904') }}</p>
                @endif
            </div>

            <div class="mdl-f">
                @if ($b)
                    <a class="btn" href="{{ route('bkg07', $b->id) }}" data-open-bk>فتح الحجز</a>
                @endif
                <button type="button" class="btn o" wire:click="hide" data-close-footer>إغلاق</button>
            </div>
        </div>
    </div>
</div>
