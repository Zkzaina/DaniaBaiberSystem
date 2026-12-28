{{-- BKG-11 «التأمين وإرجاعه» (US-038): a window over BKG-07 in three modes, as the prototype: add («تسجيل التأمين»), edit («حفظ»,
     the type and the note) and refund («رد التأمين», after C-110 in the browser). Escape and «إغلاق» close it. --}}
@php
    use App\Support\Money;
@endphp
<div x-data x-on:keydown.escape.window="$wire.close()"
     x-on:confirm-security-refund.window="Dania.confirm({ code: 'C-110', vars: { 'المبلغ': $event.detail.amount, 'الفرع': $event.detail.branch }, then: () => $wire.confirmAnswer() })">
    <div class="ov sheet paysheet" x-on:click.self="$wire.close()">
        <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="security-title" data-security-window data-mode="{{ $mode }}">
            <div class="mdl-h">
                <h2 id="security-title">{{ $title }}</h2>
                <button type="button" class="ib" aria-label="إغلاق" wire:click="close" data-close><x-icon name="close" /></button>
            </div>

            <form class="mdl-b" wire:submit.prevent="save" data-dirty-guard data-security-form>
                @if ($mode === 'refund')
                    <dl class="sum" style="margin-bottom:12px" data-refund-sums>
                        <dt>المحتفظ به</dt><dd class="num" data-held>{{ Money::format((int) $deposit?->amount_fils) }}</dd>
                        <dt>المخصوم للغرامات</dt><dd class="num" data-deducted>{{ Money::format($deducted) }}</dd>
                        <dt>المبلغ الذي سيُرد</dt><dd class="num" data-left>{{ Money::format($left) }}</dd>
                    </dl>
                @elseif ($mode === 'edit')
                    <dl class="sum" style="margin-bottom:12px">
                        <dt>مبلغ التأمين</dt><dd class="num" data-amount-fixed>{{ Money::format((int) $deposit?->amount_fils) }}</dd>
                    </dl>
                    <div class="infobox"><x-icon name="msg" /><span>المبلغ لا يتغيّر بعد التسجيل. للتصحيح ألغِ قيد التأمين من الحركات المالية ثم سجّله من جديد.</span></div>
                @else
                    <x-field name="amount" label="مبلغ التأمين" required>
                        <div class="row">
                            <input id="amount" class="in num" wire:model="amount" inputmode="decimal" dir="ltr" autocomplete="off" data-amount="pos" aria-describedby="amount-error">
                            <span class="muted">{{ Money::UNIT }}</span>
                        </div>
                    </x-field>
                @endif

                @if ($mode !== 'refund')
                    <x-field name="type" label="النوع" required>
                        <div class="seg" role="radiogroup" aria-label="النوع">
                            @foreach ($types as $t)
                                <label class="chip pick"><input type="radio" name="type" value="{{ $t->value }}" wire:model.live="type" data-type="{{ $t->value }}"> {{ $t->label() }}</label>
                            @endforeach
                        </div>
                    </x-field>
                @endif

                @if ($mode === 'add')
                    <x-field name="method" label="طريقة الدفع" required>
                        <div class="seg" role="radiogroup" aria-label="طريقة الدفع">
                            @foreach ($methods as $m)
                                <label class="chip pick"><input type="radio" name="method" value="{{ $m->value }}" wire:model.live="method" data-method="{{ $m->value }}"> {{ $m->label() }}</label>
                            @endforeach
                        </div>
                    </x-field>
                @endif

                @if ($mode !== 'edit')
                    <x-field name="branch_id" label="الصندوق" required>
                        <select id="branch_id" class="sel" wire:model="branch_id" aria-describedby="branch_id-error">
                            <option value="">اختاري…</option>
                            @foreach ($branches as $br)
                                <option value="{{ $br->id }}">{{ $br->name }}</option>
                            @endforeach
                        </select>
                    </x-field>

                    <div class="g2">
                        <x-date name="paid_date" label="{{ $mode === 'refund' ? 'تاريخ ووقت الرد: التاريخ' : 'تاريخ ووقت القبض: التاريخ' }}" required wire:model="paid_date" />
                        <x-time name="paid_time" label="{{ $mode === 'refund' ? 'تاريخ ووقت الرد: الوقت' : 'تاريخ ووقت القبض: الوقت' }}" required wire:model="paid_time" />
                    </div>
                @endif

                <x-field name="note" label="ملاحظة">
                    <input id="note" class="in" wire:model="note" maxlength="255" aria-describedby="note-error">
                </x-field>
            </form>

            <div class="mdl-f">
                @if ($mode === 'refund')
                    <button type="button" class="btn d" wire:click="save" wire:loading.attr="disabled" data-save @disabled($left <= 0)>رد التأمين</button>
                @elseif ($mode === 'edit')
                    <button type="button" class="btn" wire:click="save" wire:loading.attr="disabled" data-save>حفظ</button>
                @else
                    <button type="button" class="btn" wire:click="save" wire:loading.attr="disabled" data-save>تسجيل التأمين</button>
                @endif
                <button type="button" class="btn o" wire:click="close" data-cancel>إلغاء</button>
            </div>
        </div>
    </div>
</div>
