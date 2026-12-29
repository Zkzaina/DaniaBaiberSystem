{{-- Fields 22–25 (the deposit) and 26–28 (the security deposit, US-038): BKG-03 and BKG-05. A draft keeps the security deposit
     unrecorded; «حفظ وتأكيد» records both. --}}
@php
    use App\Enums\PaymentMethod;
@endphp
<x-amount name="deposit" label="العربون" required wire:model.live.blur="deposit" />
<x-field name="pay_method" label="طريقة الدفع" required>
    <div class="segw" role="radiogroup" aria-label="طريقة الدفع">
        @foreach ($this->payMethods() as $value => $label)
            <label><input type="radio" name="pay_method" value="{{ $value }}" wire:model.live="pay_method" data-method="{{ $value }}"> {{ $label }}</label>
        @endforeach
    </div>
</x-field>
@if ($this->showsBox() || trim($security) !== '')
    <x-field name="cash_branch_id" label="الصندوق" required>
        <select id="cash_branch_id" class="in" wire:model="cash_branch_id">
            <option value="">اختاري…</option>
            @foreach ($this->branches() as $br)
                <option value="{{ $br->id }}">{{ $br->name }}</option>
            @endforeach
        </select>
    </x-field>
@endif
@if ($this->showsReference())
    <x-field name="reference_no" label="رقم المرجع">
        <input id="reference_no" class="in" dir="ltr" maxlength="50" wire:model="reference_no">
    </x-field>
@endif
@if ($securityOpen)
    <div class="card" style="padding:12px;margin-bottom:12px;background:#fffaf1" data-security-fields>
        <div class="row" style="margin-bottom:6px"><b class="grow">التأمين</b><button type="button" class="btn sm g" wire:click="removeSecurity" data-act="sec-close">إزالة التأمين</button></div>
        <x-amount name="security" label="مبلغ التأمين" wire:model.live.blur="security" />
        <x-field name="security_type" label="نوع التأمين" required>
            <div class="segw" role="radiogroup" aria-label="نوع التأمين">
                @foreach (\App\Enums\SecurityType::cases() as $t)
                    <label><input type="radio" name="security_type" value="{{ $t->value }}" wire:model.live="security_type" data-security-type="{{ $t->value }}"> {{ $t->label() }}</label>
                @endforeach
            </div>
        </x-field>
        <x-field name="security_method" label="طريقة دفع التأمين" required>
            <div class="segw" role="radiogroup" aria-label="طريقة دفع التأمين">
                @foreach ([PaymentMethod::Cash, PaymentMethod::Cliq, PaymentMethod::Bank] as $m)
                    <label><input type="radio" name="security_method" value="{{ $m->value }}" wire:model.live="security_method" data-security-method="{{ $m->value }}"> {{ $m->label() }}</label>
                @endforeach
            </div>
            <p class="hint">الصندوق نفسه المختار للعربون.</p>
        </x-field>
    </div>
@else
    <div class="row" style="margin-bottom:12px"><button type="button" class="btn o" wire:click="$set('securityOpen', true)" data-act="sec-open"><x-icon name="plus" /> تأمين</button></div>
@endif
