{{-- FIN-03 · حركة مستقلة (US-067): one form for a standalone income or expense, in the order of the spec's fields 1–10.
     An income is always paid on its day (pending on the box); an expense shows its status, and its method, box and
     time only when it is paid now. --}}
@php
    use App\Enums\PaymentMethod;
    use App\Support\StandaloneEntries;
    $income = $this->isIncome();
    $paidNow = $this->paidNow();
    $selected = $this->selectedBooking();
@endphp
<div x-data="{
        dirty: false,
        leave() {
            const go = () => { window.location.href = @js($this->backUrl()) };
            this.dirty ? Dania.confirm({ code: 'C-001', then: go }) : go();
        },
     }" x-on:keydown.escape.window="if (! document.querySelector('.ov.cf')) leave()" x-on:input="dirty = true" x-on:change="dirty = true">
    <div class="ov sheet">
        <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="standalone-title">
            <div class="mdl-h">
                <h2 id="standalone-title">حركة مستقلة</h2>
                <button type="button" class="ib" aria-label="إغلاق" x-on:click="leave()" data-close><x-icon name="close" /></button>
            </div>

    <form class="mdl-b" id="standalone-form" x-on:submit.prevent="$wire.save()" data-standalone>
        <x-field name="direction" label="الاتجاه" required>
            <div class="segw" role="radiogroup" aria-label="الاتجاه">
                <label><input type="radio" name="direction" value="in" wire:model.live="direction" data-direction="in"> إيراد</label>
                <label><input type="radio" name="direction" value="out" wire:model.live="direction" data-direction="out"> مصروف</label>
            </div>
        </x-field>

        <x-field name="description" label="البيان" required>
            <input id="description" class="in" wire:model="description" maxlength="255" autocomplete="off" placeholder="مثل: فاتورة كهرباء" data-description>
        </x-field>

        <x-field name="amount" label="المبلغ" required>
            <div class="row">
                <input id="amount" class="in num" wire:model="amount" inputmode="decimal" dir="ltr" autocomplete="off" data-amount>
                <span class="muted">{{ \App\Support\Money::UNIT }}</span>
            </div>
        </x-field>

        <x-field name="bookingSearch" label="الحجز المرتبط" :hint="$income ? 'الإيراد المرتبط لا يغيّر متبقي الحجز.' : 'المصروف المرتبط يدخل في تكاليف الحجز وربحه.'">
            @if ($selected)
                <div class="row card" style="padding:8px 12px" data-booking-chosen>
                    <b class="grow num" dir="ltr" style="text-align:right">{{ $selected->number }}</b>
                    <span class="muted small">{{ $selected->customer?->name }}</span>
                    <button type="button" class="btn sm g" wire:click="clearBooking" data-booking-clear>إزالة</button>
                </div>
            @else
                <div class="sbox">
                    <x-icon name="search" />
                    <input id="bookingSearch" wire:model.live.debounce.300ms="bookingSearch" autocomplete="off" placeholder="رقم الحجز أو اسم العميل" data-booking-search>
                </div>
                @php($matches = $this->bookingMatches())
                @if (count($matches))
                    <div class="pickl">
                        @foreach ($matches as $b)
                            <button type="button" wire:click="pickBooking({{ $b->id }})" wire:key="b{{ $b->id }}" data-booking-pick>
                                <span class="grow"><b class="num" dir="ltr">{{ $b->number }}</b> · {{ $b->customer?->name }}</span>
                                @if ($b->status)<x-badge :status="$b->status->value" />@endif
                            </button>
                        @endforeach
                    </div>
                @endif
            @endif
        </x-field>

        @unless ($income)
            <x-field name="status" label="الحالة" required>
                <div class="segw" role="radiogroup" aria-label="الحالة">
                    <label><input type="radio" name="status" value="paid" wire:model.live="status" data-status="paid"> مدفوع الآن</label>
                    <label><input type="radio" name="status" value="due" wire:model.live="status" data-status="due"> مستحق</label>
                </div>
            </x-field>

            @if ($status === 'due')
                <x-date name="dueDate" label="تاريخ الاستحقاق" required wire:model="dueDate" />
            @endif
        @endunless

        @if ($paidNow)
            <x-field name="method" label="الطريقة" required>
                <div class="segw" role="radiogroup" aria-label="الطريقة">
                    @foreach (StandaloneEntries::METHODS as $m)
                        <label><input type="radio" name="method" value="{{ $m->value }}" wire:model.live="method" data-method="{{ $m->value }}"> {{ $m->label() }}</label>
                    @endforeach
                </div>
            </x-field>

            <x-field name="branch" label="الصندوق" required>
                <select id="branch" class="sel" wire:model="branch" data-box>
                    <option value="">اختاري…</option>
                    @foreach ($this->branches() as $br)
                        <option value="{{ $br->id }}">{{ $br->name }}</option>
                    @endforeach
                </select>
            </x-field>

            <div class="g2">
                <x-date name="date" label="التاريخ" required wire:model="date" />
                <x-time name="time" label="الوقت" required wire:model="time" />
            </div>
        @endif

        <x-field name="note" label="ملاحظة">
            <input id="note" class="in" wire:model="note" maxlength="255" autocomplete="off" data-note>
        </x-field>
    </form>

            <div class="mdl-f">
                <button type="submit" form="standalone-form" class="btn" data-save>حفظ</button>
                <a class="btn o" href="{{ $this->backUrl() }}" x-on:click.prevent="leave()" data-cancel>إلغاء</a>
            </div>
        </div>
    </div>
</div>
