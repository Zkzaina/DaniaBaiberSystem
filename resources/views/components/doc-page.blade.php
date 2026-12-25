{{--
    A document with a page of its own (WithDocPage), as the prototype's docShell: «طباعة», «تنزيل PDF» and the paper's
    size above the A4 sheet, which is the very page the PDF is made from, in a frame fitted to the screen width.
    The buttons wait for the sheet to load (FSD DOC-01 #2 and #3); a grey sheet shows until then.

        <x-doc-page :sheet="$sheet" note="نصف A4 أفقي على ورقة A4" />
        <x-doc-page :sheet="$sheet" note="A4 عمودي" :warn="msg('W-701')" />       a line above the sheet, never printed

    On a phone «تنزيل PDF» opens the device's share menu; without one, or if it cannot open, the file is downloaded.
    Without a connection the loaded sheet still prints (its audit line is written when the connection is back), and
    «تنزيل PDF», which the server makes, waits for the connection.
--}}
@props(['sheet', 'note', 'warn' => null])
<div data-doc-page x-data="{
        ready: false,
        online: navigator.onLine,
        init() {
            // the sheet may have finished loading before this script started
            this.$nextTick(() => {
                const d = this.$refs.frame.contentDocument;
                if (d?.URL === 'about:srcdoc' && d.readyState === 'complete') this.loaded();
            });
        },
        async loaded() {
            // the Arabic fonts too, so a quick «طباعة» does not print in another font; 3 seconds at most
            const sheet = this.$refs.frame.contentWindow;
            await Promise.race([sheet.document.fonts.ready, new Promise(r => setTimeout(r, 3000))]);
            await sheet.sheetReady; // a long document is dealt out to its pages first (print-pages.blade.php)
            this.ready = true;
            this.fit();
            sheet.document.fonts.ready.then(() => this.fit()); // slow fonts change the height
        },
        fit() {
            const f = this.$refs.frame, box = this.$refs.box;
            const h = f.contentDocument.body.offsetHeight; // not scrollHeight, which never goes below the frame's own height
            const size = () => {
                const w = box.clientWidth, s = Math.min(1, w / 794);
                f.style.height = h + 'px';
                f.style.transform = 'scale(' + s + ')';
                box.style.height = Math.ceil(h * s) + 'px';
                return w;
            };
            if (size() !== box.clientWidth) size(); // the scrollbar of the page came in and took some width
        },
        print() {
            this.$refs.frame.contentWindow.print();
            const log = () => this.$wire.logPrint();
            navigator.onLine ? log() : window.addEventListener('online', log, { once: true });
        },
        async pdf() {
            if (! matchMedia('(max-width: 1023px) and (pointer: coarse)').matches) return this.$wire.printPdf();
            const f = await this.$wire.printShare();
            if (f) this.share(new File([Uint8Array.from(atob(f.data), c => c.charCodeAt(0))], f.name, { type: f.type }));
        },
        async share(file) {
            if (navigator.canShare?.({ files: [file] })) {
                try {
                    return await navigator.share({ files: [file], title: file.name });
                } catch (e) {
                    if (e.name === 'AbortError') return; // closed without choosing
                }
            }
            const a = document.createElement('a');
            a.href = URL.createObjectURL(file);
            a.download = file.name;
            a.click();
            setTimeout(() => URL.revokeObjectURL(a.href), 5000);
        },
     }"
     x-on:resize.window="ready && fit()" x-on:online.window="online = true" x-on:offline.window="online = false">
    <div class="docbar">
        <button type="button" class="btn" data-print disabled :disabled="! ready" x-on:click="print()"><x-icon name="print" /> طباعة</button>
        <button type="button" class="btn o" data-pdf disabled :disabled="! ready || ! online" x-on:click="pdf()" wire:loading.attr="disabled" wire:target="printPdf, printShare"><x-icon name="dl" /> تنزيل PDF</button>
        <span class="grow"></span>
        <span class="muted small">{{ $note }}</span>
    </div>
    @if ($warn)
        <div class="banner w" data-warn><x-icon name="alert" /><span>{{ $warn }}</span></div>
    @endif
    <div class="docs" wire:ignore>
        <div class="skel" x-show="! ready" data-state="loading" aria-busy="true" aria-label="جارٍ التحميل"></div>
        {{-- always laid out, with no height until it has loaded: a hidden frame cannot be measured --}}
        <div class="pp-sheet" x-ref="box" style="height:0" :class="ready && 'on'">
            <iframe x-ref="frame" title="معاينة الطباعة" srcdoc="{{ $sheet }}" x-on:load="loaded()"></iframe>
        </div>
    </div>
</div>
