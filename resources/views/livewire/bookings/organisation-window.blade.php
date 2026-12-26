{{-- ORG-01 · التنظيمات (US-050): the arrangement details of an event booking. A page that looks like a window, opened from
     BKG-07, BKG-01 and ORG-02. «إدراج» puts a team member's name into the last field the user touched (or the last value
     field). Read only for a completed or cancelled booking (A-27). The unsaved-changes guard is the form's data-dirty-guard. --}}
@php
    use App\Support\AmmanTime;
@endphp
<div class="page" data-org-window>
    <div class="row" style="justify-content:space-between;align-items:center;margin-bottom:12px">
        <div>
            <h1 style="font-size:1.25rem;margin:0">التنظيمات — {{ $booking->number }}</h1>
            <div class="small">
                @if ($booking->starts_at)
                    {{ AmmanTime::date($booking->starts_at) }}
                @endif
                @if ($venue !== '')
                    · {{ $venue }}
                @endif
            </div>
        </div>
        <a class="ib" aria-label="إغلاق" href="{{ route('bkg07', $booking->id) }}" data-close><x-icon name="close" /></a>
    </div>

    @if ($readOnly)
        <p class="banner info" data-readonly>هذا الحجز منتهٍ أو ملغى، والتنظيمات للقراءة فقط.</p>
    @endif

    <form class="card" wire:submit.prevent="save" data-dirty-guard data-org-form style="max-width:720px"
          x-data="{
              last: null,
              remember(e) { if (e.target.matches('[data-org-field]')) this.last = e.target; },
              inputs() { return [...this.$root.querySelectorAll('[data-org-value]')]; },
              insert(name) {
                  let el = this.last && this.last.isConnected ? this.last : this.inputs().pop();
                  if (!el) return;
                  el.focus();
                  const s = el.selectionStart ?? el.value.length, t = el.selectionEnd ?? s;
                  el.value = el.value.slice(0, s) + name + el.value.slice(t);
                  const pos = s + name.length;
                  el.setSelectionRange(pos, pos);
                  el.dispatchEvent(new Event('input', { bubbles: true }));
                  el.dispatchEvent(new Event('change', { bubbles: true }));
              },
          }"
          x-on:focusin="remember($event)"
          x-on:organisation-line-added.window="$nextTick(() => { const els = inputs(); els.length && els[els.length - 1].focus(); })">

        {{-- الفريق --}}
        <section style="margin-bottom:14px" data-org-team>
            <h3 style="font-size:1rem;margin:0 0 6px">الفريق</h3>
            @forelse ($team as $m)
                <div class="row" style="justify-content:space-between;align-items:center;gap:8px;padding:4px 0" data-org-member>
                    <span>
                        <b>{{ $m['name'] }}</b>
                        @if ($m['role'] !== '') <span class="small">({{ $m['role'] }})</span> @endif
                        @if ($m['colour']) <span class="small">· {{ $m['colour'] }}</span> @endif
                    </span>
                    @unless ($readOnly)
                        <button type="button" class="btn sm o" data-insert x-on:click="insert(@js($m['name']))">إدراج</button>
                    @endunless
                </div>
            @empty
                <p class="muted" data-org-no-team>لم يُعيَّن أحد بعد.</p>
            @endforelse
        </section>

        {{-- الوقت --}}
        <x-field name="time" label="الوقت">
            <textarea id="time" class="in" rows="2" maxlength="{{ App\Support\Organisation::MAX_TIME }}" wire:model="time"
                      @disabled($readOnly) data-org-field data-org-time></textarea>
        </x-field>
        @if (! $readOnly && trim($time) !== $defaultTime)
            <button type="button" class="btn sm o" wire:click="restoreTime" data-restore-time style="margin:-4px 0 10px">استعادة من الحجز</button>
        @endif

        {{-- سطور التصنيفات --}}
        @forelse ($lines as $i => $l)
            <div wire:key="line-{{ $l['uid'] }}" data-org-line data-category="{{ $l['category_id'] }}">
                <x-field name="lines.{{ $l['uid'] }}.value" :label="$l['name'] . ($l['active'] ? '' : ' (معطّل)')" required>
                    <textarea id="lines.{{ $l['uid'] }}.value" class="in" rows="2" maxlength="{{ App\Support\Organisation::MAX_VALUE }}"
                              wire:model="lines.{{ $i }}.value" @disabled($readOnly) data-org-field data-org-value></textarea>
                </x-field>
                <div class="row" style="gap:8px;margin:-4px 0 10px">
                    @unless ($readOnly)
                        <button type="button" class="btn sm o" wire:click="removeLine('{{ $l['uid'] }}')" aria-label="حذف السطر" data-remove-line>×</button>
                    @endunless
                    @if (! $readOnly && $l['auto'] && $venue !== '' && $l['value'] !== $venue)
                        <button type="button" class="btn sm o" wire:click="restoreVenue('{{ $l['uid'] }}')" data-restore-venue>استعادة من الحجز</button>
                    @endif
                </div>
            </div>
        @empty
            <p class="muted" data-org-no-lines>لم تُضَف تصنيفات بعد. تضيفها المديرة من الإعدادات.</p>
        @endforelse

        {{-- + تصنيف --}}
        @unless ($readOnly)
            @if ($choices->isNotEmpty())
                <x-field name="pick" label="إضافة تصنيف">
                    <select id="pick" class="in" data-org-pick
                            x-on:change="if ($event.target.value) { $wire.addLine(parseInt($event.target.value)); $event.target.value = ''; }">
                        <option value="">+ تصنيف</option>
                        @foreach ($choices as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </x-field>
            @endif
        @endunless

        <div class="row" style="gap:6px;margin-top:12px">
            @unless ($readOnly)
                <button type="submit" class="btn" data-save data-ok>حفظ</button>
            @endunless
            <a class="btn o" href="{{ route('bkg07', $booking->id) }}" data-x>إلغاء</a>
        </div>
    </form>
</div>
