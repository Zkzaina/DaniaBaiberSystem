{{-- SUP-04 row «⋮» (US-033): «إلغاء الأمر» only, shown while the order is awaiting (C-601). --}}
<div class="rmenu-w" x-data="{ open: false, top: 0, left: 0,
        toggle() { const r = $refs.btn.getBoundingClientRect(); this.top = r.bottom + 4; this.left = Math.max(8, Math.min(r.left, innerWidth - 228)); this.open = ! this.open; } }"
     x-on:keydown.escape="open = false" x-on:click.outside="open = false" x-on:scroll.window="open = false" x-on:resize.window="open = false">
    <button type="button" class="ib kebab" aria-label="إجراءات {{ $p->number }}" aria-haspopup="menu" :aria-expanded="open" x-ref="btn" x-on:click="toggle()" data-kebab="{{ $p->id }}">
        <x-icon name="more" />
    </button>
    <div class="rmenu card" role="menu" x-show="open" x-cloak x-bind:style="`top:${top}px;left:${left}px`">
        <button type="button" role="menuitem" class="danger" data-cancel-po
                x-on:click="open = false; Dania.confirm({ code: 'C-601', title: 'إلغاء أمر الشراء', ok: 'إلغاء الأمر', danger: true, vars: { 'الرقم': @js($p->number) }, then: () => $wire.cancel({{ $p->id }}) })">
            <x-icon name="trash" /> إلغاء الأمر</button>
    </div>
</div>
