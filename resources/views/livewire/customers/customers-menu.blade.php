{{-- CUS-01 row «⋮» (US-020), as the prototype: «تعديل», «+ حجز جديد», «اتصال» and «واتساب» (with a number), «حذف» (SA and AD). --}}
<div class="rmenu-w" x-data="{ open: false, top: 0, left: 0,
        toggle() { const r = $refs.btn.getBoundingClientRect(); this.top = r.bottom + 4; this.left = Math.max(8, Math.min(r.left, innerWidth - 228)); this.open = ! this.open; } }"
     x-on:keydown.escape="open = false" x-on:click.outside="open = false" x-on:scroll.window="open = false" x-on:resize.window="open = false">
    <button type="button" class="ib kebab" aria-label="إجراءات {{ $c->displayName() }}" aria-haspopup="menu" :aria-expanded="open" x-ref="btn" x-on:click="toggle()" data-kebab="{{ $c->id }}">
        <x-icon name="more" />
    </button>
    <div class="rmenu card" role="menu" x-show="open" x-cloak x-bind:style="`top:${top}px;left:${left}px`">
        <button type="button" role="menuitem" data-edit x-on:click="open = false; Livewire.dispatch('open-customer-form', { id: {{ $c->id }} })"><x-icon name="doc" /> تعديل</button>
        <a role="menuitem" data-new-booking href="{{ route(\App\Support\Navigation::routeName('BKG-02'), ['customer' => $c->id]) }}"><x-icon name="plus" /> حجز جديد</a>
        @if ($c->phone)
            <a role="menuitem" data-call href="{{ \App\Support\Phone::telHref($c->phone) }}"><x-icon name="phone" /> اتصال</a>
        @endif
        @if ($c->whatsapp || $c->phone)
            <a role="menuitem" data-wa href="{{ \App\Support\Phone::whatsappHref($c->whatsapp ?: $c->phone) }}" target="_blank" rel="noopener"><x-icon name="wa" /> واتساب</a>
        @endif
        @if ($this->canDelete())
            <button type="button" role="menuitem" class="danger" data-delete
                    x-on:click="open = false; Dania.confirm({ code: 'C-002', title: 'حذف عميل', danger: true, vars: { 'الاسم': @js($c->displayName()) }, then: () => $wire.delete({{ $c->id }}) })">
                <x-icon name="trash" /> حذف</button>
        @endif
    </div>
</div>
