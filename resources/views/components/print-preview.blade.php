{{--
    CMP-12 · the print preview of a Livewire screen that uses WithPrint, as in the prototype:
    the A4 sheet with «طباعة», «حفظ PDF», «حفظ صورة» (reports only), «مشاركة» (phone) and «إغلاق».
    The sheet is the very page the PDF is made from, shown in a frame and fitted to the screen width.

        <button type="button" class="btn o" wire:click="openPrint">طباعة</button>
        <x-print-preview />
--}}
@if ($this->printOpen)
    @php($preview = $this->printPreview())
    <div class="pp" data-print-preview role="dialog" aria-modal="true" aria-label="معاينة الطباعة"
         x-data="{
             width: {{ $preview['landscape'] ? 1123 : 794 }},
             fit() {
                 const f = this.$refs.frame, box = this.$refs.box;
                 const h = f.contentDocument?.documentElement.scrollHeight || (this.width === 794 ? 1123 : 794);
                 const s = Math.min(1, box.clientWidth / this.width);
                 f.style.width = this.width + 'px';
                 f.style.height = h + 'px';
                 f.style.transform = 'scale(' + s + ')';
                 box.style.height = Math.ceil(h * s) + 'px';
             },
             print() {
                 this.$refs.frame.contentWindow.print();
                 this.$wire.logPrint();
             },
             async share() {
                 const f = await this.$wire.printShare();
                 if (!f) return;
                 const bin = atob(f.data), bytes = new Uint8Array(bin.length);
                 for (let i = 0; i < bin.length; i++) bytes[i] = bin.charCodeAt(i);
                 const file = new File([bytes], f.name, { type: f.type });
                 if (navigator.canShare && navigator.canShare({ files: [file] })) {
                     try { await navigator.share({ files: [file], title: f.name }); } catch (e) {}
                 } else {
                     const a = document.createElement('a');
                     a.href = URL.createObjectURL(file); a.download = f.name; a.click();
                     setTimeout(() => URL.revokeObjectURL(a.href), 5000);
                 }
             },
         }"
         x-on:keydown.escape.window="$wire.closePrint()"
         x-on:resize.window="fit()"
         x-init="$nextTick(() => $refs.close.focus())">
        <div class="bar">
            <button type="button" class="btn" data-print x-on:click="print()"><x-icon name="print" /> طباعة</button>
            <button type="button" class="btn o" data-pdf wire:click="printPdf" wire:loading.attr="disabled" wire:target="printPdf"><x-icon name="dl" /> حفظ PDF</button>
            @if ($preview['image'])
                <button type="button" class="btn o" data-png wire:click="printPng" wire:loading.attr="disabled" wire:target="printPng"><x-icon name="image" /> حفظ صورة</button>
            @endif
            <button type="button" class="btn o only-mob" data-share x-on:click="share()" wire:loading.attr="disabled" wire:target="printShare"><x-icon name="share" /> مشاركة</button>
            <button type="button" class="btn o" data-close x-ref="close" wire:click="closePrint"><x-icon name="close" /> إغلاق</button>
        </div>
        <div class="pp-sheet" x-ref="box" style="max-width: {{ $preview['landscape'] ? 1123 : 794 }}px">
            <iframe x-ref="frame" title="معاينة الطباعة" srcdoc="{{ $preview['html'] }}" x-on:load="fit()"></iframe>
        </div>
    </div>
@endif
