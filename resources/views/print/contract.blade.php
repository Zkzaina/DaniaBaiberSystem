{{--
    DOC-01 · عقد الحجز (US-052), as the prototype: the ten parts of the FSD on A4 pages, printed inside print.sheet.
    Its data comes from App\Support\BookingContract and nowhere else: no cost, payable, supplier, team or profit (BR-071).
    «عناصر الحفل» for events only, «البنود» for all but henna, «التأمين» for events and rentals (the prototype's log).
--}}
@php
    use App\Enums\TransactionStatus;
    use App\Support\AmmanTime;
    use App\Support\BookingBalance;
    use App\Support\Phone;
@endphp
<style>
    /* the shared terms block, in the size of the titles of the contract */
    .page .terms h5 { margin: 10px 0 4px; font-size: 13px; }
    .page .terms .na { color: #6f6f6f; }
    .page .sig { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; padding-top: 44px; }
    .page .sig div { border-top: 1px solid #999; padding-top: 6px; text-align: center; font-size: 12px; }
</style>
<x-print-pages :watermark="$watermark">
    <x-slot:head>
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
                عقد حجز<br>
                <span class="num" dir="ltr" data-number>{{ $b->number }}</span><br>
                <span class="sm">تاريخ الإصدار {{ AmmanTime::date(now()) }}</span>
            </div>
        </div>
    </x-slot:head>

    <section data-part="customer">
        <h5>بيانات العميل</h5>
        <div class="kv2">
            <div><span>الاسم</span><b data-customer>{{ $b->customer?->name ?: '—' }}</b></div>
            <div><span>رقم الهاتف</span><b class="num" dir="ltr" data-phone>{{ Phone::format($b->customer?->phone) ?: '—' }}</b></div>
        </div>
    </section>

    <section data-part="booking">
        <h5>بيانات الحجز</h5>
        <div class="kv2">
            @foreach ($details as $label => $value)
                <div><span>{{ $label }}</span>@if ($label === 'رابط الموقع')<b dir="ltr" style="font-weight:400;font-size:11px" data-detail="{{ $label }}">{{ $value }}</b>@else<b data-detail="{{ $label }}">{{ $value }}</b>@endif</div>
            @endforeach
        </div>
    </section>

    @if ($elements !== null)
        <section data-part="elements" data-split="rows">
            <h5>عناصر الحفل</h5>
            <table>
                <thead><tr><th style="width:34%">العنصر</th><th>التفاصيل</th></tr></thead>
                <tbody>
                    @foreach ($elements as $e)
                        <tr data-element><td>{{ $e['name'] }}</td><td>@if ($e['value'] === null)<span class="na">لا ينطبق</span>@else{{ $e['value'] }}@endif</td></tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endif

    @if ($lines !== null)
        <section data-part="lines" data-split="rows">
            <h5>البنود</h5>
            <table>
                <thead><tr><th>البند</th><th style="width:70px">الكمية</th><th>التفاصيل</th></tr></thead>
                <tbody>
                    @forelse ($lines as $l)
                        <tr data-line><td>@if ($l['kid'])&nbsp;&nbsp;↳ @endif{{ $l['name'] }}</td><td class="num">{{ $l['qty'] }}</td><td>{{ $l['details'] }}</td></tr>
                    @empty
                        <tr><td colspan="3">لا توجد بنود.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    @endif

    <section data-part="amounts">
        <h5>المبالغ</h5>
        <div class="kv2">
            <div><span>السعر النهائي</span><b data-price>{{ money((int) $b->final_price_fils) }}</b></div>
            @foreach ($fines as $f)
                <div data-fine><span>غرامة: {{ $f['type'] }}</span><b>{{ money($f['amount']) }}</b></div>
            @endforeach
            <div><span>الإجمالي المستحق</span><b data-due>{{ money($due) }}</b></div>
        </div>
    </section>

    <section data-part="payments" data-split="rows">
        <h5>الدفعات</h5>
        <table>
            <thead><tr><th>التاريخ</th><th>النوع</th><th>الطريقة</th><th>المبلغ</th></tr></thead>
            <tbody>
                @forelse ($payments as $p)
                    <tr data-payment>
                        <td class="num">{{ AmmanTime::date($p->paid_at) }}</td>
                        <td>{{ $p->kind->label() }}@if ($p->transaction->status === TransactionStatus::Pending) <span class="na">({{ __('statuses.revenue.pending') }})</span>@endif</td>
                        <td>{{ $p->method->label() }}</td>
                        <td class="num">{{ money($p->amount_fils) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">لا توجد دفعات.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="kv2" style="margin-top:6px">
            @if ($moved > 0)
                <div><span>رصيد العميل</span><b data-moved>{{ money($moved) }}</b></div>
            @endif
            <div><span>المدفوع</span><b data-paid>{{ money($paid) }}</b></div>
            {{-- «—» on the contract of a cancelled booking: nothing is owed on it --}}
            <div><span>المتبقي</span><b data-remaining>{{ BookingBalance::remainingText($b, $remaining) }}</b></div>
        </div>
    </section>

    @if ($security)
        <section data-part="security">
            <h5>التأمين</h5>
            @if ($deposit)
                <div class="kv2">
                    @foreach ($deposit as $label => $value)
                        <div><span>{{ $label }}</span><b data-deposit="{{ $label }}">{{ $value }}</b></div>
                    @endforeach
                </div>
            @else
                <p style="margin:0">لا يوجد تأمين.</p>
            @endif
        </section>
    @endif

    <div data-part="terms" data-split="text"><x-contract-terms :terms="$terms" /></div>

    <section class="sig" data-part="signatures">
        <div>توقيع العميل</div>
        <div>عن دانيا بيبرس<br><span style="font-size:11px" data-responsible>{{ $b->responsible?->name }}</span></div>
    </section>
</x-print-pages>
