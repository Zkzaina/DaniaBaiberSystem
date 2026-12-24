@php use App\Support\AmmanTime; use App\Support\Phone; @endphp
{{-- GEN-01 · البحث العام (US-007), as the prototype's window. The text goes to the server only from 2 characters,
     300 ms after typing stops; under 2 characters the window shows «آخر ما فتحتِه». --}}
<div data-search-window
     x-data="{
        shown: false, term: '', timer: null,
        get short() { return this.term.trim().length < {{ $this::MIN }} },
        show() { this.shown = true; this.$nextTick(() => this.$refs.q.focus()) },
        hide() { this.shown = false; clearTimeout(this.timer) },
        typed() {
            clearTimeout(this.timer);
            if (this.short) return;
            this.timer = setTimeout(() => $wire.set('q', this.term.trim()), 300);
        },
        move(step) {
            const rows = [...this.$el.querySelectorAll('.srow')].filter((b) => b.offsetParent);
            if (!rows.length) return;
            const at = rows.indexOf(document.activeElement);
            const next = at + step;
            if (next < 0) return this.$refs.q.focus();
            rows[Math.min(next, rows.length - 1)].focus();
        },
     }"
     x-on:open-search.window="show()"
     x-on:keydown.escape.window="if (shown && ! document.querySelector('.ov.cf')) hide()">
    <div class="ov srch" x-show="shown" x-cloak x-on:click.self="hide()"
         x-on:keydown.arrow-down.prevent="move(1)" x-on:keydown.arrow-up.prevent="move(-1)">
        <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="search-title">
            <div class="mdl-h">
                <h2 id="search-title">البحث العام</h2>
                <button type="button" class="ib" aria-label="إغلاق" data-search-close x-on:click="hide()"><x-icon name="close" /></button>
            </div>
            <div class="row srch-in">
                <x-icon name="search" />
                <input x-ref="q" data-q type="text" enterkeyhint="search" x-model="term" x-on:input="typed()" maxlength="{{ $this::MAX }}"
                       placeholder="ابحثي عن حجز أو عميل أو فري لانسر أو مورد أو صنف" aria-label="نص البحث" autocomplete="off">
            </div>

            {{-- under 2 characters: the last 5 records opened from the search --}}
            <div x-show="short" data-recent>
                @if ($this->recent)
                    <div class="sg">
                        <h4>آخر ما فتحتِه</h4>
                        @foreach ($this->recent as $r)
                            <button type="button" class="srow" wire:click="open('{{ $r['key'] }}', {{ $r['id'] }})" wire:key="r-{{ $r['key'] }}-{{ $r['id'] }}">
                                <x-icon name="clock" /><span class="grow">{{ $r['label'] }}</span>
                            </button>
                        @endforeach
                    </div>
                @else
                    <p class="muted small srch-hint">اكتبي حرفين على الأقل للبحث.</p>
                @endif
            </div>

            {{-- CMP-04 loading: grey rows while the server answers --}}
            <div x-show="! short && term.trim() !== $wire.q" x-cloak class="srch-load" data-loading aria-hidden="true">
                <div class="skel" style="height:18px;width:40%"></div><div class="skel" style="height:40px"></div><div class="skel" style="height:40px"></div>
            </div>

            <div x-show="! short && term.trim() === $wire.q" x-cloak data-results aria-live="polite">
                @php($text = $this->text())
                @if (mb_strlen($text) >= $this::MIN)
                    @forelse ($this->results as $group)
                        <div class="sg" data-group="{{ $group['key'] }}" wire:key="g-{{ $group['key'] }}">
                            <h4>{{ $group['title'] }}</h4>
                            @foreach ($group['rows'] as $row)
                                <button type="button" class="srow" data-result wire:click="open('{{ $group['key'] }}', {{ $row->id }})" wire:key="{{ $group['key'] }}-{{ $row->id }}">
                                    @if ($group['key'] === 'booking')
                                        <b class="num" dir="ltr">{{ $row->number }}</b>
                                        <span class="grow">{{ $row->customer?->name ?? '—' }}</span>
                                        <span class="small muted num">{{ $row->starts_at && ! $row->postponed_without_date ? AmmanTime::date($row->starts_at) : 'بلا موعد' }}</span>
                                        <x-badge group="booking" :status="$row->status->value" />
                                    @elseif ($group['key'] === 'freelancer')
                                        <span class="grow">{{ $row->name }} <span class="small muted">{{ $row->roles->pluck('name')->implode('، ') }}</span></span>
                                        <span class="num muted" dir="ltr">{{ Phone::format($row->whatsapp) }}</span>
                                    @else
                                        <span class="grow">{{ $row->name }}</span>
                                        <span class="num muted" dir="ltr">{{ $row->phone ? Phone::format($row->phone) : '' }}</span>
                                    @endif
                                </button>
                            @endforeach
                            @if ($group['total'] > $this::PER_GROUP)
                                <a class="srow srch-all" href="{{ $group['all'] }}" data-all>عرض الكل ({{ $group['total'] }})</a>
                            @endif
                        </div>
                    @empty
                        <p class="muted srch-none" data-none>لا توجد نتائج لـ «{{ $text }}».</p>
                    @endforelse
                @endif
            </div>
        </div>
    </div>
</div>
