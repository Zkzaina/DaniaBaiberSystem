{{-- BKG-07 «الدفعات» (US-048b, BR-086), as the prototype's PANE.pay: the payments in time order with kind, amount,
     date and time, method (and reference), box, receiver, remaining after it, the entry status (CMP-13) and «إيصال»
     (DOC-02, US-053); cancelled ones struck through. Then the totals, the credit uses and the loyalty-point uses
     (amount and method only; the points balance is in CUS-03, BR-195). --}}
@php
    use App\Enums\TransactionStatus;
    use App\Livewire\Bookings\BookingPage;
    use App\Support\AmmanTime;
    use App\Support\BookingBalance;
    $at = fn ($d) => $d ? AmmanTime::date($d).' '.AmmanTime::time($d->format('H:i')) : '—';
@endphp
<div data-payments>
    <div class="row" style="justify-content:space-between;margin-bottom:8px">
        <b>سجل الدفعات</b>
        @if (BookingPage::can($b, 'payments'))
            <button type="button" class="btn sm" data-act="pay-tab" wire:click="pay"><x-icon name="plus" /> تسجيل دفعة</button>
        @endif
    </div>

    @if ($payments->isEmpty())
        <p class="muted" data-empty>لا توجد دفعات بعد.</p>
    @else
        <div class="scroll">
            <table class="tbl">
                <thead><tr><th>النوع</th><th>المبلغ</th><th>التاريخ والوقت</th><th>الطريقة</th><th>الصندوق</th><th>المستلم</th><th>المتبقي بعدها</th><th>حالة القيد</th><th></th></tr></thead>
                <tbody>
                    @foreach ($payments as $p)
                        @php($cancelled = $p->transaction?->status === TransactionStatus::Cancelled)
                        <tr @class(['strike' => $cancelled]) data-payment="{{ $p->id }}">
                            <td>{{ $p->kind->label() }}</td>
                            <td class="num">{{ money((int) $p->amount_fils) }}</td>
                            <td class="num">{{ $at($p->paid_at) }}</td>
                            <td>{{ $p->method->label() }}@if ($p->reference_no) <span class="small muted" dir="ltr">{{ $p->reference_no }}</span>@endif</td>
                            <td>{{ $p->method->movesBox() ? ($p->branch?->name ?? '—') : '—' }}</td>
                            <td>{{ $p->receiver?->name ?? '—' }}</td>
                            <td class="num" data-after>{{ $cancelled ? '—' : BookingBalance::remainingText($b, $remainingAfter[$p->id]) }}</td>
                            <td>@if ($p->transaction)<x-badge group="revenue" :status="$p->transaction->status->value" />@else —@endif</td>
                            <td>@if (! $cancelled)<a class="btn sm o" data-receipt="{{ $p->id }}" href="{{ route('doc02', $p->id) }}"><x-icon name="doc" /> إيصال</a>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="sep"></div>
    <dl class="sum" data-payment-totals>
        <dt>إجمالي المدفوع</dt><dd class="num"><b data-amount="paid">{{ money($paid) }}</b></dd>
        <dt>المتبقي</dt><dd class="num"><b data-amount="remaining">{{ BookingBalance::remainingText($b, $remaining) }}</b></dd>
    </dl>

    @if ($creditUses->isNotEmpty())
        <h4>استخدامات رصيد العميل</h4>
        <ul style="margin:0;padding-inline-start:18px" data-credit-uses>
            @foreach ($creditUses as $u)
                <li class="small">{{ $at($u->created_at?->setTimezone(AmmanTime::ZONE)) }} — {{ $u->note ?: 'دفعة من رصيد العميل' }} <b class="num">{{ $u->is_difference && $u->signedFils() > 0 ? '+ ' : '' }}{{ money((int) $u->amount_fils) }}</b></li>
            @endforeach
        </ul>
    @endif

    @if ($pointUses->isNotEmpty())
        <h4>استخدامات نقاط الولاء</h4>
        <ul style="margin:0;padding-inline-start:18px" data-point-uses>
            @foreach ($pointUses as $p)
                <li class="small">{{ $at($p->paid_at) }} — {{ $p->kind->label() }} بطريقة «نقاط الولاء» <b class="num">{{ money((int) $p->amount_fils) }}</b></li>
            @endforeach
        </ul>
    @endif
</div>
