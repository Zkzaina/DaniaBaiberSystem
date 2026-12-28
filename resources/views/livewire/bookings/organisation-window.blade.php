{{-- ORG-01 · التنظيمات (US-050): the arrangement details of an event booking. A page drawn as the prototype's wide window, opened from
     BKG-07, BKG-01 and ORG-02. «إدراج» puts a team member's name into the last field the user touched (or the last value
     field). Read only for a completed or cancelled booking (A-27). The unsaved-changes guard is the form's data-dirty-guard. --}}
@php
    use App\Support\AmmanTime;
@endphp
<div class="ov sheet" data-org-window x-data x-on:keydown.escape.window="if (! document.querySelector('.ov.cf')) $refs.close.click()">
    <div class="mdl wide" role="dialog" aria-modal="true" aria-labelledby="org-title">
        <div class="mdl-h">
            <h2 id="org-title">التنظيمات — {{ $booking->number }}</h2>
            <a class="ib" aria-label="إغلاق" href="{{ $closeUrl }}" x-ref="close" data-close><x-icon name="close" /></a>
        </div>

    <form class="mdl-b" id="org-form" wire:submit.prevent="save" data-dirty-guard data-org-form
          x-data="{
              last: null,
              remember(e) { if (e.target.matches('[data-org-field]')) this.last = e.target; },
              inputs() { return [...this.$root.querySelectorAll('[data-org-value]')]; },
              insert(name) {
                  let el = this.last && this.last.isConnected ? this.last : this.inputs().pop();
                  if (!el) return;
                  el.focus();
                  const s = el.selectionStart ?? el.value.length, t = el.selectionEnd ?? s, before = el.value.slice(0, s);
                  if (before && ! /[\s،,(]$/.test(before)) name = '، ' + name;   // as the prototype: names stay apart
                  el.value = el.value.slice(0, s) + name + el.value.slice(t);
                  const pos = s + name.length;
                  el.setSelectionRange(pos, pos);
                  el.dispatchEvent(new Event('input', { bubbles: true }));
                  el.dispatchEvent(new Event('change', { bubbles: true }));
              },
          }"
          x-on:focusin="remember($event)"
          x-on:organisation-line-added.window="$nextTick(() => { const els = inputs(); els.length && els[els.length - 1].focus(); })">

        <p class="muted small" style="margin-bottom:10px" @if ($readOnly) data-readonly @endif>{{ $booking->starts_at ? AmmanTime::dayLabel($booking->starts_at) : 'بلا موعد' }} · {{ $venue !== '' ? $venue : '—' }}@if ($readOnly) · للقراءة فقط @endif</p>

        <div class="f" data-org-team>
            <div class="lbl">الفريق</div>
            @if (count($team))
                <div class="org-team">
                    @foreach ($team as $m)
                        <span class="p" data-org-member>
                            @if ($m['hex'])<span class="sw" style="background:{{ $m['hex'] }}" title="{{ $m['colour'] }}"></span>@endif
                            {{ $m['name'] }} <span class="muted small">{{ $m['role'] }}</span>
                            @unless ($readOnly)<button type="button" class="btn sm g" data-insert x-on:click="insert(@js($m['name']))">إدراج</button>@endunless
                        </span>
                    @endforeach
                </div>
            @else
                <p class="muted small" data-org-no-team>لم يُعيَّن أحد بعد.</p>
            @endif
        </div>

        <div @class(['f', 'bad' => $errors->has('time')])>
            <div class="row">
                <label for="time" class="grow">الوقت</label>
                @if (! $readOnly && trim($time) !== $defaultTime)
                    <button type="button" class="btn sm g" wire:click="restoreTime" data-restore-time>استعادة من الحجز</button>
                @endif
            </div>
            <textarea id="time" class="in" rows="2" maxlength="{{ App\Support\Organisation::MAX_TIME }}" wire:model="time"
                      @readonly($readOnly) data-org-field data-org-time></textarea>
            <div class="ferr" role="alert">{{ $errors->first('time') }}</div>
        </div>

        @forelse ($lines as $i => $l)
            @php($bad = $errors->first('lines.'.$l['uid'].'.value'))
            <div class="org-row" wire:key="line-{{ $l['uid'] }}" data-org-line data-category="{{ $l['category_id'] }}">
                <b>{{ $l['name'] }}{{ $l['active'] ? '' : ' (معطّل)' }}</b>
                <div @class(['f', 'bad' => $bad]) style="margin:0">
                    <textarea id="lines.{{ $l['uid'] }}.value" class="in" rows="2" maxlength="{{ App\Support\Organisation::MAX_VALUE }}" aria-label="{{ $l['name'] }}"
                              wire:model="lines.{{ $i }}.value" @readonly($readOnly) data-org-field data-org-value></textarea>
                    <div class="ferr" role="alert">{{ $bad }}</div>
                </div>
                @unless ($readOnly)
                    <div class="row" style="gap:2px">
                        @if ($l['auto'] && $venue !== '' && $l['value'] !== $venue)
                            <button type="button" class="btn sm g" wire:click="restoreVenue('{{ $l['uid'] }}')" data-restore-venue>استعادة من الحجز</button>
                        @endif
                        <button type="button" class="ib" wire:click="removeLine('{{ $l['uid'] }}')" aria-label="إزالة {{ $l['name'] }}" data-remove-line><x-icon name="close" /></button>
                    </div>
                @endunless
            </div>
        @empty
            <p class="muted" data-org-no-lines>لم تُضَف تصنيفات بعد.@unless ($hasCategories) تضيفها المديرة من الإعدادات.@endunless</p>
        @endforelse

        {{-- «+ تصنيف»: a menu of the categories that are not used yet --}}
        @unless ($readOnly)
            <div class="rmenu-w" x-data="{ open: false, top: 0, left: 0,
                    toggle() { const r = $refs.btn.getBoundingClientRect(); this.top = Math.min(r.bottom + 4, innerHeight - 240); this.left = Math.max(8, Math.min(r.right - 220, innerWidth - 228)); this.open = ! this.open; } }"
                 x-on:keydown.escape.stop="open = false" x-on:click.outside="open = false">
                <button type="button" class="btn o" aria-haspopup="menu" :aria-expanded="open" x-ref="btn" x-on:click="toggle()" data-org-pick @disabled($choices->isEmpty())><x-icon name="plus" /> تصنيف</button>
                <div class="rmenu card" role="menu" x-show="open" x-cloak x-bind:style="`top:${top}px;left:${left}px;max-height:230px;overflow:auto`">
                    @foreach ($choices as $c)
                        <button type="button" role="menuitem" wire:key="cat{{ $c->id }}" x-on:click="open = false; $wire.addLine({{ $c->id }})" data-org-add="{{ $c->id }}"><x-icon name="plus" /> {{ $c->name }}</button>
                    @endforeach
                </div>
            </div>
        @endunless
    </form>

        <div class="mdl-f">
            @unless ($readOnly)
                <button type="submit" form="org-form" class="btn" data-save data-ok>حفظ</button>
            @endunless
            <a class="btn o" href="{{ $closeUrl }}" data-x>{{ $readOnly ? 'إغلاق' : 'إلغاء' }}</a>
        </div>
    </div>
</div>
