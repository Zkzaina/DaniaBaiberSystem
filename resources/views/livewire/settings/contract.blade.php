{{-- SET-06 · نموذج العقد وشروطه (US-014), as in the prototype: «معاينة العقد» at the top, a card per term with
     «B عريض» and «• قائمة», the footer note, and «حفظ» and «إلغاء» enabled only when something changed.
     Each term is edited in place (bold and lists only); its hidden textarea carries the HTML to the server,
     which cleans it. The counter shows the visible characters; typing is not stopped at the limit (E-009 on save). --}}
@php
    use App\Support\ContractTerms;
    $dirty = $this->dirty();
@endphp
<div>
    <div class="ph">
        <h2>نموذج العقد وشروطه</h2>
        <div class="bar"><button type="button" class="btn o" wire:click="openPrint" data-preview><x-icon name="doc" /> معاينة العقد</button></div>
    </div>
    <p class="hint" style="margin-bottom:10px">النص يظهر في العقد. تصميم العقد يُعدَّل من بياناتي حسب الطلب.</p>

    <form wire:submit="save" id="contract-form" data-dirty-guard novalidate>
        @foreach (ContractTerms::TERMS as $key => [$label])
            <section @class(['card', 'fsec', 'f', 'bad' => $errors->has('terms.'.$key)]) wire:key="term-{{ $key }}-{{ $revision }}"
                     x-data="{
                        count: 0, own: false,
                        measure() { return this.$refs.ed.innerText.replace(/\n/g, '').length },
                        sync() {
                            this.own = true;
                            this.$refs.ta.value = this.$refs.ed.innerHTML;
                            this.$refs.ta.dispatchEvent(new Event('input', { bubbles: true }));
                            this.own = false;
                            this.count = this.measure();
                        },
                        {{-- the cursor, as a count of characters from the start (a list moves it to the line start) --}}
                        pos() {
                            const s = getSelection();
                            if (! s.rangeCount || ! s.isCollapsed || ! this.$refs.ed.contains(s.anchorNode)) return null;
                            const pre = s.getRangeAt(0).cloneRange();
                            pre.selectNodeContents(this.$refs.ed);
                            pre.setEnd(s.anchorNode, s.anchorOffset);
                            return pre.toString().length;
                        },
                        place(n) {
                            const walk = document.createTreeWalker(this.$refs.ed, NodeFilter.SHOW_TEXT);
                            for (let node = walk.nextNode(); node; node = walk.nextNode()) {
                                if (n <= node.length) { getSelection().collapse(node, n); return; }
                                n -= node.length;
                            }
                        },
                        fmt(cmd) {
                            if (document.activeElement !== this.$refs.ed) this.$refs.ed.focus();
                            const at = cmd === 'bold' ? null : this.pos();
                            document.execCommand(cmd);
                            if (at !== null) this.place(at);
                            this.sync();
                        },
                     }"
                     x-init="count = measure(); $refs.ta.addEventListener('input', () => { if (! own) { $refs.ed.innerHTML = $refs.ta.value; count = measure(); } })">
                <div class="row" style="margin-bottom:6px">
                    <h3 class="grow" style="margin:0" id="lbl-{{ $key }}">{{ $label }}</h3>
                    <button type="button" class="btn sm g" aria-label="عريض" data-bold x-on:mousedown.prevent x-on:click="fmt('bold')"><b>B</b> عريض</button>
                    <button type="button" class="btn sm g" data-list x-on:mousedown.prevent x-on:click="fmt('insertUnorderedList')">• قائمة</button>
                </div>
                <div class="in rte" contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="lbl-{{ $key }}"
                     aria-describedby="{{ $key }}-error" id="ed-{{ $key }}" data-editor="{{ $key }}" x-ref="ed" wire:ignore
                     x-on:input="sync()">{!! ContractTerms::clean($terms[$key] ?? '') !!}</div>
                <textarea id="tr-{{ $key }}" name="{{ $key }}" hidden x-ref="ta" wire:model.live.debounce.400ms="terms.{{ $key }}"></textarea>
                <div class="hint num"><span x-text="count"></span> / {{ ContractTerms::MAX }}</div>
                <div class="ferr" id="{{ $key }}-error" role="alert">{{ $errors->first('terms.'.$key) }}</div>
            </section>
        @endforeach

        @php($footer = ContractTerms::FOOTER)
        <section @class(['card', 'fsec', 'f', 'bad' => $errors->has('terms.'.$footer)]) x-data="{ count: @js(mb_strlen($terms[$footer] ?? '')) }">
            <h3 style="margin:0 0 6px"><label for="tr-{{ $footer }}">{{ ContractTerms::FOOTER_LABEL }}</label></h3>
            <textarea id="tr-{{ $footer }}" class="in" rows="2" wire:model.live.debounce.400ms="terms.{{ $footer }}"
                      aria-describedby="{{ $footer }}-error" x-on:input="count = $el.value.length"></textarea>
            <div class="hint num"><span x-text="count"></span> / {{ ContractTerms::FOOTER_MAX }}</div>
            <div class="ferr" id="{{ $footer }}-error" role="alert">{{ $errors->first('terms.'.$footer) }}</div>
        </section>

        <div class="fbar">
            <span class="grow"></span>
            <div class="btns">
                <button type="submit" class="btn" data-save @disabled(! $dirty) wire:loading.attr="disabled">حفظ</button>
                <button type="button" class="btn o" data-cancel @disabled(! $dirty)
                        x-on:click="Dania.confirm({ code: 'C-001', title: 'تغييرات غير محفوظة', then: () => { Dania.markClean(); return $wire.cancel(); } })">إلغاء</button>
            </div>
        </div>
    </form>

    <x-print-preview />
</div>
