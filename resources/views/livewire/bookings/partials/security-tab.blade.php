{{-- BKG-07 «التأمين والغرامات» (US-048b, US-038), as the prototype's PANE.sec: the security deposit with its type and status,
     and the buttons of BKG-11 (add, edit, refund). The fines list comes with US-039 (BKG-12). --}}
@php
    use App\Support\Money;
@endphp
<div data-security>
    <h4>التأمين</h4>
    @if ($deposit)
        <dl class="sum" data-deposit>
            <dt>المبلغ</dt><dd class="num" data-deposit-amount>{{ Money::format($deposit->amount_fils) }}</dd>
            <dt>النوع</dt><dd data-deposit-type>{{ $deposit->type->label() }}</dd>
            <dt>الحالة</dt>
            <dd data-deposit-status>
                @if (! $deposit->transaction_id)
                    غير مسجّل بعد (مع المسودة)
                @elseif ($deposit->refunded_at)
                    تم رد التأمين
                @elseif ($deposit->type === \App\Enums\SecurityType::NonRefundable)
                    غير مسترد
                @else
                    محتفظ به
                @endif
            </dd>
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
    @if (\App\Livewire\Bookings\BookingPage::can($b, 'fine'))
        <div class="row" style="justify-content:flex-end;margin-bottom:6px">
            <a class="btn sm" data-act="fine" href="{{ route('bkg12', $b->id) }}"><x-icon name="plus" /> غرامة</a>
        </div>
    @endif
    <p class="muted" data-empty="fines">لا توجد غرامات.</p>
</div>
