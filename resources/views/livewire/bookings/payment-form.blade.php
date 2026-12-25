{{-- BKG-10 · تسجيل دفعة (US-035), as the prototype: a window (a drawer on a phone) with «المتبقي», the fields and «تسجيل»;
     after saving, S-109 with «طباعة الإيصال» and «إغلاق». Over BKG-07 ($embedded, US-048b) closing tells the page;
     on its own page it goes back to the booking. --}}
@php
    use App\Support\Money;
    $done = $this->payment();
    $back = route('bkg07', $b->id);
@endphp
<div x-data="{
        close() {
            const go = () => { Dania.markClean(); @if ($embedded) $wire.close(); @else location.href = @js($back); @endif };
            ! @js((bool) $done) && Dania.isDirty() ? Dania.confirm({ code: 'C-001', title: 'تغييرات غير محفوظة', then: go }) : go();
        },
    }"
     x-on:payment-confirm-draft.window="Dania.confirm({ code: 'C-103', title: 'تأكيد الحجز', vars: { 'المبلغ': $event.detail.amount }, then: () => { Dania.markClean(); return $wire.save(); } })">
    <div class="ov sheet paysheet" x-on:keydown.escape.window="close()">
        <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="pay-title" data-payment-form>
            <div class="mdl-h">
                <h2 id="pay-title">تسجيل دفعة — <span class="num" dir="ltr">{{ $b->number }}</span></h2>
                <button type="button" class="ib" aria-label="إغلاق" x-on:click="close()" data-close><x-icon name="close" /></button>
            </div>

            @if ($done)
                <div class="mdl-b">
                    <div class="state" style="padding:20px" data-success>
                        <div class="orn" aria-hidden="true"></div>
                        <h3>{{ msg('S-109', ['المبلغ' => Money::number($done->amount_fils)]) }}</h3>
                        <p class="muted">النوع: {{ $done->kind->label() }} · حالة القيد: {{ __('statuses.revenue.'.$done->transaction->status->value) }}@if ($confirmedNow) · تم تأكيد الحجز <span class="num" dir="ltr">{{ $b->number }}</span>@endif</p>
                    </div>
                </div>
                <div class="mdl-f">
                    <a class="btn" href="{{ route('doc02', $done->id) }}" data-receipt><x-icon name="print" /> طباعة الإيصال</a>
                    @if ($embedded)
                        <button type="button" class="btn o" wire:click="close" data-done>إغلاق</button>
                    @else
                        <a class="btn o" href="{{ $back }}" data-done>إغلاق</a>
                    @endif
                </div>
            @else
                {{-- a form, so the C-001 guard and the kept inputs (US-089) read its fields; «تسجيل» is the button below --}}
                <form class="mdl-b" data-dirty-guard x-on:submit.prevent>
                    <div class="infobox"><x-icon name="money" /><span>المتبقي: <b class="num" data-remaining>{{ Money::format($this->remaining()) }}</b></span></div>
                    @error('booking')<div class="ferr" role="alert" data-booking-error>{{ $message }}</div>@enderror

                    <x-field name="amount" label="المبلغ" required>
                        <div class="row">
                            <input id="amount" class="in num" wire:model.live.blur="amount" inputmode="decimal" dir="ltr" autocomplete="off" data-amount="pos" aria-describedby="amount-error">
                            <span class="muted">{{ Money::UNIT }}</span>
                            <button type="button" class="btn sm o" wire:click="fillRemaining" data-full>المتبقي كاملاً</button>
                        </div>
                    </x-field>
                    <dl class="sum" style="margin-bottom:12px"><dt>النوع</dt><dd data-kind>{{ $this->kindLabel() }}</dd></dl>

                    <x-field name="method" label="طريقة الدفع" required>
                        <div class="seg" role="radiogroup" aria-label="طريقة الدفع">
                            @foreach ($this->methods() as $value => $label)
                                <label class="chip pick"><input type="radio" name="method" value="{{ $value }}" wire:model.live="method" data-method="{{ $value }}"> {{ $label }}</label>
                            @endforeach
                        </div>
                    </x-field>

                    @if (! in_array($method, ['customer_credit', 'loyalty_points'], true))
                        <x-field name="branch_id" label="الصندوق" required>
                            <select id="branch_id" class="sel" wire:model="branch_id" aria-describedby="branch_id-error">
                                <option value="">اختاري…</option>
                                @foreach ($this->branches() as $br)
                                    <option value="{{ $br->id }}">{{ $br->name }}</option>
                                @endforeach
                            </select>
                        </x-field>
                    @endif

                    <div class="g2">
                        <x-date name="paid_date" label="تاريخ ووقت القبض: التاريخ" required wire:model="paid_date" />
                        <x-time name="paid_time" label="تاريخ ووقت القبض: الوقت" required wire:model="paid_time" />
                    </div>

                    <x-field name="received_by" label="المستلم" required>
                        <select id="received_by" class="sel" wire:model="received_by" aria-describedby="received_by-error">
                            <option value="">اختاري…</option>
                            @foreach ($this->receivers() as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </x-field>

                    @if ($this->showsReference())
                        <x-field name="reference_no" label="رقم المرجع">
                            <input id="reference_no" class="in" wire:model="reference_no" maxlength="50" dir="ltr" aria-describedby="reference_no-error">
                        </x-field>
                    @endif

                    <x-field name="note" label="ملاحظة">
                        <input id="note" class="in" wire:model="note" maxlength="255" aria-describedby="note-error">
                    </x-field>
                </form>
                <div class="mdl-f">
                    <button type="button" class="btn" wire:click="submit" wire:loading.attr="disabled" data-save data-submit>تسجيل</button>
                    <button type="button" class="btn o" x-on:click="close()" data-cancel>إلغاء</button>
                </div>
            @endif
        </div>
    </div>
</div>
