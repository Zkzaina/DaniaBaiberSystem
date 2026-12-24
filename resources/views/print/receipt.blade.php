{{--
    DOC-02 · إيصال قبض (US-053), as the prototype: half an A4 sheet across, with the cut line at the middle of the paper
    (A-84). Printed inside print.sheet. «ختم الفرع» and the payment's reference number are the prototype's.
    A cancelled payment carries «ملغى» across the receipt; one waiting to be confirmed has no mark (FSD DOC-02).
    Loyalty points show as a method only, never their balance (BR-195).
--}}
@php
    use App\Support\AmmanTime;
    use App\Support\MoneyWords;
    use App\Support\Phone;
    $branch = $b->branch;
@endphp
<style>
    /* Half of the paper; very long names or addresses make it a little taller, so no line is ever cut off. */
    .half { display: flex; min-height: 148.5mm; padding: 28px 36px 10px; }
    .rcpt { position: relative; flex: 1; min-width: 0; overflow: hidden; display: flex; flex-direction: column; border: 1px dashed #b98948; border-radius: 6px; padding: 20px 26px; }
    .ph1 { display: flex; align-items: center; gap: 12px; border-bottom: 3px double #b98948; padding-bottom: 10px; margin-bottom: 16px; }
    .ph1 img { width: 58px; height: 58px; border-radius: 50%; }
    .ph1 .grow { flex: 1; }
    .ph1 .bn { font: 28px/1.2 "Aref Ruqaa", serif; color: #771d36; }
    .ph1 .sm { font-size: 11.5px; font-weight: 400; }
    .ph1 .tt { text-align: left; font-weight: 700; font-size: 15px; line-height: 1.5; }
    .kv2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 2px 18px; font-size: 13px; }
    .kv2 div { display: flex; gap: 6px; }
    .kv2 b { min-width: 0; overflow-wrap: anywhere; }
    .kv2 span { color: #6d5d52; min-width: 92px; }
    .total { margin: 12px 0; padding: 10px 12px; background: #faf1e2; border-radius: 6px; }
    .total .amt { font-size: 22px; font-weight: 700; color: #771d36; }
    .sig { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-top: auto; padding-top: 36px; }
    .sig div { border-top: 1px solid #999; padding-top: 6px; text-align: center; font-size: 12px; }
    .cutline { margin: 0 36px; border-top: 1px dashed #aaa; text-align: center; font-size: 10px; color: #999; }
</style>
<div class="half">
    <div class="rcpt">
        <div class="ph1">
            <img src="{{ $logo }}" alt="">
            <div class="grow">
                <div class="bn">دانيا بيبرس</div>
                <div class="sm" data-branch>
                    {{ $branch?->name }}@if ($branch?->address_ar) · {{ $branch->address_ar }}@endif
                    @if ($branch?->whatsapp) · <span dir="ltr">{{ Phone::format($branch->whatsapp) }}</span>@endif
                </div>
            </div>
            <div class="tt">
                إيصال قبض<br>
                <span class="num" dir="ltr" data-number>{{ $number }}</span><br>
                <span class="sm">تاريخ الإصدار {{ AmmanTime::date(now()) }}</span>
            </div>
        </div>

        <div class="kv2">
            <div><span>التاريخ والوقت</span><b data-at>{{ AmmanTime::dateTime($p->paid_at) }}</b></div>
            <div><span>رقم الحجز</span><b class="num" dir="ltr" data-booking>{{ $b->number }}</b></div>
            <div><span>استلمنا من</span><b data-from>{{ $b->customer?->name ?: '—' }}</b></div>
            <div><span>نوع الحجز</span><b data-type>{{ $b->type->label() }}@if ($b->eventType) · {{ $b->eventType->name }}@endif</b></div>
            <div><span>النوع</span><b data-kind>{{ $p->kind->label() }}</b></div>
            <div><span>تاريخ الحجز</span><b data-day>{{ $b->list_at ? AmmanTime::date($b->list_at) : '—' }}</b></div>
            <div><span>الطريقة</span><b data-method>{{ $p->method->label() }}@if ($p->reference_no) · {{ $p->reference_no }}@endif</b></div>
            <div><span>السعر النهائي</span><b data-price>{{ money((int) $b->final_price_fils) }}</b></div>
        </div>

        <div class="total">
            <div>المبلغ: <span class="amt num" data-amount>{{ money($p->amount_fils) }}</span></div>
            <div data-words>{{ MoneyWords::of($p->amount_fils) }}</div>
        </div>

        <div class="kv2">
            <div><span>المدفوع حتى هذه الدفعة</span><b data-paid>{{ money($paid) }}</b></div>
            <div><span>المتبقي بعدها</span><b data-after>{{ money($after) }}</b></div>
        </div>

        <div class="sig">
            <div data-receiver>المستلِمة: {{ $p->receiver?->name ?? '—' }}<br>التوقيع</div>
            <div>ختم الفرع</div>
        </div>

        @if ($cancelled)
            <div class="wm" data-cancelled>ملغى</div>
        @endif
    </div>
</div>
<div class="cutline">✂ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─</div>
