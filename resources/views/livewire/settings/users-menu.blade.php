{{-- SET-01 row «⋮»: «تعديل», «إعادة إرسال بيانات الدخول» (active) or «تفعيل» (inactive). «تعطيل» opens its window (US-005). --}}
<div class="rmenu-w" x-data="{ open: false, top: 0, left: 0,
        toggle() { const r = $refs.btn.getBoundingClientRect(); this.top = r.bottom + 4; this.left = Math.max(8, Math.min(r.left, innerWidth - 228)); this.open = ! this.open; } }"
     x-on:keydown.escape="open = false" x-on:click.outside="open = false" x-on:scroll.window="open = false" x-on:resize.window="open = false">
    <button type="button" class="ib kebab" aria-label="إجراءات {{ $u->name }}" aria-haspopup="menu" :aria-expanded="open" x-ref="btn" x-on:click="toggle()" data-kebab="{{ $u->id }}">
        <x-icon name="more" />
    </button>
    <div class="rmenu card" role="menu" x-show="open" x-cloak x-bind:style="`top:${top}px;left:${left}px`">
        <button type="button" role="menuitem" x-on:click="open = false; $wire.openForm({{ $u->id }})"><x-icon name="doc" /> تعديل</button>
        @if ($u->is_active)
            <button type="button" role="menuitem" data-resend
                    x-on:click="open = false; Dania.confirm({ code: 'C-801', title: 'إعادة إرسال بيانات الدخول', vars: { 'الاسم': @js($u->name) }, then: () => $wire.resend({{ $u->id }}) })">
                <x-icon name="msg" /> إعادة إرسال بيانات الدخول</button>
            <button type="button" role="menuitem" data-disable x-on:click="open = false; $wire.openDisable({{ $u->id }})"><x-icon name="close" /> تعطيل</button>
        @else
            <button type="button" role="menuitem" data-activate
                    x-on:click="open = false; Dania.confirm({ code: 'C-802', title: 'تفعيل الحساب', vars: { 'الاسم': @js($u->name) }, then: () => $wire.activate({{ $u->id }}) })">
                <x-icon name="eye" /> تفعيل</button>
        @endif
    </div>
</div>
