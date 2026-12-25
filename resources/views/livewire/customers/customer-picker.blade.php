@php use App\Support\LoyaltyPoints; use App\Support\Money; use App\Support\Phone; @endphp
{{-- CMP-10 · اختيار العميل (US-019), as the prototype: a search field, or the chosen customer with «تغيير». --}}
<div class="f cpick" data-customer-picker
     x-data="{ shown: false }"
     x-on:click.outside="shown = false"
     x-on:customer-exists.window="if ($event.detail.picker === $wire.$id) Dania.confirm({
        code: 'C-301', title: 'رقم مسجل', vars: { 'الاسم': $event.detail.name },
        then: () => { Dania.markClean(); $wire.dispatch('close-customer-form'); return $wire.choose($event.detail.id); },
     })">
    <label for="customer-q-{{ $this->getId() }}">العميل</label>
    @if ($this->chosen)
        <div class="row card cpick-chosen" data-chosen>
            <b class="grow">{{ $this->chosen->displayName() }}</b>
            <span class="num muted" dir="ltr">{{ Phone::format($this->chosen->phone) }}</span>
            <button type="button" class="btn sm g" wire:click="clear" data-change>تغيير</button>
        </div>
        @if ($line = $this->balanceLine($this->chosen))
            <div class="hint" data-balances>{{ $line }}</div>
        @endif
        @unless ($this->chosen->phone)
            <div class="hint cpick-warn" data-w109>{{ msg('W-109') }}</div>
        @endunless
    @else
        <div class="sbox">
            <x-icon name="search" />
            <input id="customer-q-{{ $this->getId() }}" data-q wire:model.live.debounce.300ms="q" maxlength="100"
                   placeholder="ابحثي بالاسم أو الرقم" autocomplete="off" x-on:focus="shown = true" x-on:input="shown = true"
                   x-on:keydown.escape="shown = false">
        </div>
        <div class="pick card" x-show="shown" x-cloak data-pick>
            @foreach ($this->results as $c)
                <button type="button" wire:click="choose({{ $c->id }})" x-on:click="shown = false" data-result wire:key="pc-{{ $c->id }}">
                    <span>{{ $c->displayName() }} <span class="muted small">· {{ $c->bookings_count }} حجوزات</span>
                        @if ($c->credit > 0)<span class="muted small" data-result-credit>· رصيد {{ Money::number($c->credit) }} د.أ</span>@endif
                        @if ($c->points !== 0)<span class="muted small" data-result-points>· {{ LoyaltyPoints::signedNumber($c->points) }} نقطة</span>@endif
                    </span>
                    <span class="num muted" dir="ltr">{{ Phone::format($c->phone) }}</span>
                </button>
            @endforeach
            <button type="button" x-on:click="shown = false; $wire.newCustomer($root.querySelector('[data-q]').value)" data-new><b class="cpick-new">+ عميل جديد</b></button>
            <button type="button" wire:click="clear" x-on:click="shown = false" data-none><span class="muted">بدون عميل</span></button>
        </div>
    @endif
</div>
