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
<div x-data="{ dirty: false }" x-on:input="dirty = true" x-on:change="dirty = true">
    <div class="ph">
        <h2>حركة مستقلة</h2>
    </div>

    <form class="card" style="max-width:640px;padding:16px" x-on:submit.prevent="$wire.save()" data-standalone>
        <x-field name="direction" label="الاتجاه" required>
            <div class="seg" role="radiogroup" aria-label="الاتجاه">
                <label class="chip pick"><input type="radio" name="direction" value="in" wire:model.live="direction" data-direction="in"> إيراد</label>
                <label class="chip pick"><input type="radio" name="direction" value="out" wire:model.live="direction" data-direction="out"> مصروف</label>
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

        <x-field name="bookingSearch" label="الحجز المرتبط">
            @if ($selected)
                <div class="row" style="gap:8px;flex-wrap:wrap" data-booking-chosen>
                    <span class="chip pick">{{ $selected->number }} · {{ $selected->customer?->name }}</span>
                    <button type="button" class="btn sm o" wire:click="clearBooking" data-booking-clear>إزالة الحجز</button>
                </div>
            @else
                <input id="bookingSearch" class="in" wire:model.live.debounce.300ms="bookingSearch" autocomplete="off" placeholder="رقم الحجز أو اسم العميل" data-booking-search>
                @foreach ($this->bookingMatches() as $b)
                    <button type="button" class="btn sm o" style="margin-top:6px" wire:click="pickBooking({{ $b->id }})" wire:key="b{{ $b->id }}" data-booking-pick>
                        <span class="num" dir="ltr">{{ $b->number }}</span> · {{ $b->customer?->name }}
                    </button>
                @endforeach
            @endif
        </x-field>

        @unless ($income)
            <x-field name="status" label="الحالة" required>
                <div class="seg" role="radiogroup" aria-label="الحالة">
                    <label class="chip pick"><input type="radio" name="status" value="paid" wire:model.live="status" data-status="paid"> مدفوع الآن</label>
                    <label class="chip pick"><input type="radio" name="status" value="due" wire:model.live="status" data-status="due"> مستحق</label>
                </div>
            </x-field>

            @if ($status === 'due')
                <x-date name="dueDate" label="تاريخ الاستحقاق" required wire:model="dueDate" />
            @endif
        @endunless

        @if ($paidNow)
            <x-field name="method" label="الطريقة" required>
                <div class="seg" role="radiogroup" aria-label="الطريقة">
                    @foreach (StandaloneEntries::METHODS as $m)
                        <label class="chip pick"><input type="radio" name="method" value="{{ $m->value }}" wire:model.live="method" data-method="{{ $m->value }}"> {{ $m->label() }}</label>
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

        <div class="row" style="gap:8px;margin-top:12px;flex-wrap:wrap">
            <button type="submit" class="btn" data-save>حفظ</button>
            <a class="btn o" href="{{ $this->backUrl() }}"
               x-on:click.prevent="dirty ? Dania.confirm({ code: 'C-001', then: () => { window.location.href = @js($this->backUrl()) } }) : (window.location.href = @js($this->backUrl()))"
               data-cancel>إلغاء</a>
        </div>
    </form>
</div>
