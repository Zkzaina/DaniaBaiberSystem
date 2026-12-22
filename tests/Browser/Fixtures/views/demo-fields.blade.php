<form wire:submit="save" data-dirty-guard novalidate>
    <x-amount name="payment" label="المبلغ" required wire:model="payment" />
    <x-amount name="price" label="السعر" required zero wire:model="price" />
    <x-phone name="phone" label="رقم الهاتف" required wire:model="phone" />
    <x-date name="event_date" label="التاريخ" required wire:model="event_date" />
    <x-time name="start" label="وقت البداية" required wire:model="start" />
    <x-time name="end" label="وقت النهاية" required wire:model="end"
            x-data x-on:change="const s = Dania.parseTime(document.getElementById('start').value), e = Dania.parseTime($el.value);
                if (s && e && e <= s) Dania.askNextDay($el).then(yes => $wire.ends_next_day = yes); else $wire.ends_next_day = false" />
    <button type="submit" class="btn" id="save" data-save>حفظ</button>

    @if ($stored)
        <pre id="stored" dir="ltr">{{ json_encode($stored) }}</pre>
        <x-phone-links id="links" :number="$stored['phone']" />
        <p id="shown" class="num">{{ money($stored['payment_fils']) }}</p>
    @endif
</form>
