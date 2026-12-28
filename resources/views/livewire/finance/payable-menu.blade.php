{{-- FIN-02 row «⋮» (US-066), as the prototype: «إلغاء الحركة» or «إلغاء الدفع», «إلغاء المستحق», «فتح الحجز», «فتح الجهة». --}}
@php($partyUrl = \App\Livewire\Finance\PayablesPage::partyUrl($p))
@if ($canCancelPayment($p) || $canCancelPayable($p) || $p->booking_id || $partyUrl)
<div class="rmenu-w" x-data="{ open: false, top: 0, left: 0,
        toggle() { const r = $refs.btn.getBoundingClientRect(); this.top = r.bottom + 4; this.left = Math.max(8, Math.min(r.left, innerWidth - 228)); this.open = ! this.open; } }"
     x-on:keydown.escape="open = false" x-on:click.outside="open = false" x-on:scroll.window="open = false" x-on:resize.window="open = false">
    <button type="button" class="ib kebab" aria-label="المزيد" aria-haspopup="menu" :aria-expanded="open" x-ref="btn" x-on:click="toggle()" data-kebab="{{ $p->id }}">
        <x-icon name="more" />
    </button>
    <div class="rmenu card" role="menu" x-show="open" x-cloak x-bind:style="`top:${top}px;left:${left}px`">
        @if ($canCancelPayment($p))
            <button type="button" role="menuitem" @class(['danger' => $p->paid_directly]) data-cancel-pay
                    x-on:click="open = false; Dania.confirm({ code: @js($p->paid_directly ? 'C-403' : 'C-405'), title: @js($p->paid_directly ? 'إلغاء الحركة' : 'إلغاء الدفع'), danger: true, reason: true, vars: { 'المبلغ': @js(\App\Support\Money::number((int) $p->paid_fils)) }, then: reason => $wire.cancelPayment({{ $p->id }}, reason) })">
                <x-icon :name="$p->paid_directly ? 'close' : 'refresh'" /> {{ $p->paid_directly ? 'إلغاء الحركة' : 'إلغاء الدفع' }}</button>
        @endif
        @if ($canCancelPayable($p))
            <button type="button" role="menuitem" class="danger" data-cancel-payable
                    x-on:click="open = false; Dania.confirm({ code: 'C-406', title: 'إلغاء المستحق', danger: true, reason: true, vars: { 'المبلغ': @js(\App\Support\Money::number($p->remainingFils())) }, then: reason => $wire.cancelPayable({{ $p->id }}, reason) })">
                <x-icon name="close" /> إلغاء المستحق</button>
        @endif
        @if ($p->booking_id)
            <a role="menuitem" href="{{ route('bkg07', $p->booking_id) }}" data-open-bk><x-icon name="eye" /> فتح الحجز</a>
        @endif
        @if ($partyUrl)
            <a role="menuitem" href="{{ $partyUrl }}" data-open-party><x-icon name="user" /> فتح الجهة</a>
        @endif
    </div>
</div>
@endif
