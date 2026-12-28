{{-- BKG-12 «إضافة غرامة» (US-039): a window over BKG-07 («+ غرامة», #40). «حفظ» adds the fine (S-112). The amount of the
     violation's default fills in and can be changed (A-42); «خصم من التأمين» shows only with a deposit still held. --}}
@php
    use App\Enums\FineCollection;
    use App\Support\Money;
@endphp
<div x-data x-on:keydown.escape.window="$wire.close()">
    <div class="ov sheet paysheet" x-on:click.self="$wire.close()">
        <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="fine-title" data-fine-window>
            <div class="mdl-h">
                <h2 id="fine-title">إضافة غرامة</h2>
                <button type="button" class="ib" aria-label="إغلاق" wire:click="close" data-close><x-icon name="close" /></button>
            </div>

            <form class="mdl-b" wire:submit.prevent="save" data-dirty-guard data-fine-form>
                <x-field name="violation_type_id" label="نوع المخالفة" required>
                    <select id="violation_type_id" class="sel" wire:model.live="violation_type_id" aria-describedby="violation_type_id-error" data-violation>
                        <option value="">اختاري…</option>
                        @foreach ($violationTypes as $v)
                            <option value="{{ $v->id }}">{{ $v->name }}</option>
                        @endforeach
                    </select>
                </x-field>

                <x-field name="amount" label="المبلغ" required>
                    <div class="row">
                        <input id="amount" class="in num" wire:model="amount" inputmode="decimal" dir="ltr" autocomplete="off" data-amount="pos" aria-describedby="amount-error">
                        <span class="muted">{{ Money::UNIT }}</span>
                    </div>
                </x-field>

                <x-field name="note" label="ملاحظة">
                    <input id="note" class="in" wire:model="note" maxlength="255" placeholder="مثل: اسم الغرض المفقود" aria-describedby="note-error">
                </x-field>

                <x-field name="collection" label="طريقة التحصيل" required>
                    <div class="segw" role="radiogroup" aria-label="طريقة التحصيل">
                        @foreach ($collections as $c)
                            @if ($c !== FineCollection::FromSecurity || $securityLeft > 0 || $collection === FineCollection::FromSecurity->value)
                                <label><input type="radio" name="collection" value="{{ $c->value }}" wire:model.live="collection" data-collection="{{ $c->value }}"> {{ $c->label() }}</label>
                            @endif
                        @endforeach
                    </div>
                </x-field>

                @if ($collection === FineCollection::FromSecurity->value)
                    <div class="infobox" data-security-left><x-icon name="msg" /><span>المتاح للخصم من التأمين: <b class="num">{{ Money::format($securityLeft) }}</b></span></div>
                @endif

                @if ($collection === FineCollection::Now->value)
                    <x-field name="method" label="طريقة الدفع" required>
                        <div class="segw" role="radiogroup" aria-label="طريقة الدفع">
                            @foreach ($methods as $value => $label)
                                <label><input type="radio" name="method" value="{{ $value }}" wire:model.live="method" data-method="{{ $value }}"> {{ $label }}</label>
                            @endforeach
                        </div>
                    </x-field>
                    @if (! in_array($method, ['customer_credit', 'loyalty_points'], true))
                        <x-field name="branch_id" label="الصندوق" required>
                            <select id="branch_id" class="sel" wire:model="branch_id" aria-describedby="branch_id-error">
                                <option value="">اختاري…</option>
                                @foreach ($branches as $br)
                                    <option value="{{ $br->id }}">{{ $br->name }}</option>
                                @endforeach
                            </select>
                        </x-field>
                    @endif
                @endif
            </form>

            <div class="mdl-f">
                <button type="button" class="btn" wire:click="save" wire:loading.attr="disabled" data-save>حفظ</button>
                <button type="button" class="btn o" wire:click="close" data-cancel>إلغاء</button>
            </div>
        </div>
    </div>
</div>
