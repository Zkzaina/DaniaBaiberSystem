{{-- FIN-01 row «⋮» (US-065): «إلغاء» (C-403 with a reason), «فتح الحجز», «إيصال», as the prototype. --}}
@php($cancelled = $t->status === \App\Enums\TransactionStatus::Cancelled)
<div class="rmenu-w" x-data="{ open: false, top: 0, left: 0,
        toggle() { const r = $refs.btn.getBoundingClientRect(); this.top = r.bottom + 4; this.left = Math.max(8, Math.min(r.left, innerWidth - 228)); this.open = ! this.open; } }"
     x-on:keydown.escape="open = false" x-on:click.outside="open = false" x-on:scroll.window="open = false" x-on:resize.window="open = false">
    <button type="button" class="ib kebab" aria-label="المزيد" aria-haspopup="menu" :aria-expanded="open" x-ref="btn" x-on:click="toggle()" data-kebab="{{ $t->id }}">
        <x-icon name="more" />
    </button>
    <div class="rmenu card" role="menu" x-show="open" x-cloak x-bind:style="`top:${top}px;left:${left}px`">
        @unless ($cancelled)
            <button type="button" role="menuitem" class="danger" data-cancel-tx
                    x-on:click="open = false; $wire.cancelText({{ $t->id }}).then(text => Dania.confirm({ code: 'C-403', title: 'إلغاء الحركة', danger: true, reason: true, text, then: reason => $wire.cancel({{ $t->id }}, reason) }))">
                <x-icon name="close" /> إلغاء</button>
        @endunless
        @if ($t->booking_id)
            <a role="menuitem" href="{{ route('bkg07', $t->booking_id) }}" data-open-bk><x-icon name="eye" /> فتح الحجز</a>
            @if (! $cancelled && $t->payment)
                <a role="menuitem" href="{{ route('doc02', $t->payment->id) }}" data-receipt><x-icon name="doc" /> إيصال</a>
            @elseif (! $cancelled && $t->deposit)
                <a role="menuitem" href="{{ route('doc02.security', $t->deposit->id) }}" data-receipt><x-icon name="doc" /> إيصال</a>
            @endif
        @endif
    </div>
</div>
