{{-- The «تسجيل الدفع» window (a sheet on a phone) of a page that uses App\Livewire\Finance\Concerns\PaysPayables:
     FIN-02 (US-066) and FRL-03 (US-022). One payable, or «دفع المحدد» with the total read only. --}}
@php
    use App\Support\Money;
@endphp
@if ($payOpen)
    <div class="ov sheet paysheet" x-data x-on:keydown.escape.window="$wire.closePay()">
        <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="pay-title" data-pay-window>
            <div class="mdl-h">
                <h2 id="pay-title">{{ $bulk ? 'دفع المحدد' : ($payTitle ?? 'تسجيل الدفع') }}</h2>
                <button type="button" class="ib" aria-label="إغلاق" wire:click="closePay" data-close><x-icon name="close" /></button>
            </div>

            <form class="mdl-b" x-on:submit.prevent>
                @if ($bulk)
                    <div class="infobox"><x-icon name="money" /><span>المجموع: <b class="num" data-total>{{ $payTotal }}</b> {{ Money::UNIT }} · {{ count($payIds) }} مستحقات، يُدفع متبقي كل منها كاملاً</span></div>
                @else
                    <x-field name="payAmount" label="المبلغ" required>
                        <div class="row">
                            <input id="payAmount" class="in num" wire:model="payAmount" inputmode="decimal" dir="ltr" autocomplete="off" data-amount>
                            <span class="muted">{{ Money::UNIT }}</span>
                        </div>
                    </x-field>
                @endif

                <x-field name="payMethod" label="طريقة الدفع" required>
                    <div class="seg" role="radiogroup" aria-label="طريقة الدفع">
                        @foreach ($this->methods() as $value => $label)
                            <label class="chip pick"><input type="radio" name="payMethod" value="{{ $value }}" wire:model.live="payMethod" data-method="{{ $value }}"> {{ $label }}</label>
                        @endforeach
                    </div>
                </x-field>

                <x-field name="payBranch" label="الصندوق" required>
                    <select id="payBranch" class="sel" wire:model="payBranch" data-box>
                        <option value="">اختاري…</option>
                        @foreach ($this->branches() as $br)
                            <option value="{{ $br->id }}">{{ $br->name }}</option>
                        @endforeach
                    </select>
                </x-field>

                <div class="g2">
                    <x-date name="payDate" label="تاريخ ووقت الدفع: التاريخ" required wire:model="payDate" />
                    <x-time name="payTime" label="تاريخ ووقت الدفع: الوقت" required wire:model="payTime" />
                </div>

                <x-field name="payBy" label="الدافع" required>
                    <select id="payBy" class="sel" wire:model="payBy" data-payer>
                        <option value="">اختاري…</option>
                        @foreach ($this->payers() as $u)
                            <option value="{{ $u->id }}">{{ $u->name }}</option>
                        @endforeach
                    </select>
                </x-field>

                <x-field name="payNote" label="ملاحظة">
                    <input id="payNote" class="in" wire:model="payNote" maxlength="255" autocomplete="off">
                </x-field>
            </form>

            <div class="mdl-f">
                @if ($payConfirm ?? null)
                    {{-- SUP-03 (US-032): C-602 asks first, then the payment is saved --}}
                    <button type="button" class="btn" data-save
                            x-on:click="Dania.confirm({ code: 'C-602', title: 'تسجيل دفعة للمورد', ok: 'تسجيل', vars: { 'المبلغ': document.querySelector('[data-amount]')?.value ?? '', 'الاسم': @js($payConfirm) }, then: () => $wire.confirmPay() })">تأكيد الدفع</button>
                @else
                    <button type="button" class="btn" wire:click="confirmPay" data-save>تأكيد الدفع</button>
                @endif
                <button type="button" class="btn o" wire:click="closePay">إلغاء</button>
            </div>
        </div>
    </div>
@endif
