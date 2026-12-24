{{-- SET-05 #7: «مفعّل» in the list. N-30 and N-31 show «دائماً»; switching off asks C-805 first. --}}
@if ($t->canSwitchOff())
    <label class="check" style="min-height:0">
        <input type="checkbox" role="switch" data-tog="{{ $t->code }}" @checked($t->is_active) aria-label="تفعيل {{ $t->name }}"
               x-on:change="if ($event.target.checked) { $wire.setActive({{ $t->id }}, true); return; }
                   $event.target.checked = true;
                   Dania.confirm({ code: 'C-805', title: 'إيقاف الإرسال', danger: true, vars: { 'القالب': @js($t->name) }, then: () => $wire.setActive({{ $t->id }}, false) });">
    </label>
@else
    <span class="muted small">دائماً</span>
@endif
