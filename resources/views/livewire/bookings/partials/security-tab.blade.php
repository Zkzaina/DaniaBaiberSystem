{{-- BKG-07 «التأمين والغرامات» (US-048b, US-038, US-039), as the prototype's PANE.sec: the security deposit with its type and
     status and the buttons of BKG-11 (add, edit, refund); then the fines with their status and «إلغاء الغرامة» (BKG-12, #40–#41). --}}
@php
    use App\Enums\FineCollection;
    use App\Enums\FineStatus;
    use App\Livewire\Bookings\BookingPage;
    use App\Support\AmmanTime;
    use App\Support\BookingFines;
    use App\Support\Money;
@endphp
<div data-security>
    <h4>التأمين</h4>
    @if ($deposit)
        <dl class="sum" data-deposit>
            <dt>المبلغ</dt><dd class="num" data-deposit-amount>{{ Money::format($deposit->amount_fils) }}</dd>
            <dt>النوع</dt><dd data-deposit-type>{{ $deposit->type->label() }}</dd>
            @if ($depositEntry)
                <dt>الطريقة</dt><dd data-deposit-method>{{ $depositEntry->method->label() }}{{ $depositEntry->branch ? ' · صندوق '.$depositEntry->branch->name : '' }}</dd>
                <dt>التاريخ</dt><dd class="num" data-deposit-at>{{ AmmanTime::dateTime($depositEntry->tx_at) }}</dd>
            @endif
            <dt>الحالة</dt>
            <dd data-deposit-status>
                {{ BookingPage::depositState($deposit) }}{{ $deposit->refunded_at ? ' في '.AmmanTime::dateTime($deposit->refunded_at) : '' }}
            </dd>
            @if ($deposit->type === \App\Enums\SecurityType::Refundable && $deposit->transaction_id)
                <dt>المخصوم للغرامات</dt><dd class="num" data-deposit-deducted>{{ Money::format($deducted) }}</dd>
                <dt>المتبقي للرد</dt><dd class="num" data-deposit-left>{{ Money::format($left) }}</dd>
            @endif
            @if ($deposit->note)
                <dt>الملاحظة</dt><dd>{{ $deposit->note }}</dd>
            @endif
        </dl>
    @else
        <p class="muted" data-empty="security">لا يوجد تأمين.</p>
    @endif

    <div class="row" style="justify-content:flex-end;gap:6px;flex-wrap:wrap;margin-bottom:12px">
        @if ($canRecord)
            <button type="button" class="btn sm" data-act="secadd" wire:click="openSecurity('add')"><x-icon name="plus" /> تسجيل تأمين</button>
        @endif
        @if ($canEdit)
            <button type="button" class="btn sm o" data-act="secedit" wire:click="openSecurity('edit')">تعديل</button>
        @endif
        @if ($canRefund)
            <button type="button" class="btn sm o" data-act="secrefund" wire:click="openSecurity('refund')">رد التأمين</button>
        @endif
    </div>

    <h4>الغرامات</h4>
    @if (BookingPage::can($b, 'fine'))
        <div class="row" style="justify-content:flex-end;margin-bottom:6px">
            <button type="button" class="btn sm" data-act="fine" wire:click="openFine"><x-icon name="plus" /> غرامة</button>
        </div>
    @endif
    @if ($fines->isEmpty())
        <p class="muted" data-empty="fines">لا توجد غرامات.</p>
    @else
        <div class="scroll" style="position:relative">
            <table class="tbl">
                <thead><tr><th>نوع المخالفة</th><th>المبلغ</th><th>طريقة التحصيل</th><th>التاريخ</th><th>سجّلها</th><th>الملاحظة</th><th>الحالة</th><th><span class="sr">إجراء</span></th></tr></thead>
                <tbody>
                    @foreach ($fines as $f)
                        <tr data-fine wire:key="fine{{ $f->id }}" @class(['strike' => $f->status === FineStatus::Cancelled])>
                            <td>{{ $f->violationType?->name }}</td>
                            <td class="num">{{ Money::format($f->amount_fils) }}</td>
                            <td>{{ $f->collection->label() }}{{ $f->collection === FineCollection::Now && $f->payment ? ' · '.$f->payment->method->label() : '' }}</td>
                            <td class="num">{{ AmmanTime::dateTime($f->created_at) }}</td>
                            <td>{{ $f->creator?->name ?? '—' }}</td>
                            <td>{{ $f->note ?: '—' }}@if ($f->cancel_reason)<div class="small">سبب الإلغاء: {{ $f->cancel_reason }}</div>@endif</td>
                            <td data-fine-status>{{ $f->status->label() }}</td>
                            <td>@if ($f->status === FineStatus::Active && BookingFines::cancellable($f))<button type="button" class="btn sm o" data-act="fine-cancel" wire:click="openFineCancel({{ $f->id }})">إلغاء الغرامة</button>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
