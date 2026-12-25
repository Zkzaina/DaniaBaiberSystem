{{--
    CMP-12 · a long document on real A4 pages, as the prototype's page engine for DOC-01 (US-052): the head, the watermark,
    «صفحة {س} من {ص}» and the issue time are on every page, alike in the preview, on paper and in the PDF.

        new PrintDocument(…, letterhead: false)              the pages carry their own head

        <x-print-pages :watermark="$watermark">
            <x-slot:head> … </x-slot:head>                   the prototype's .ph1: logo, branch, title and number
            <section> … </section>                           kept whole: it moves to the next page when it does not fit
            <section data-split="rows"><h5>…</h5><table>…</table> … </section>
                                                             its rows go on, under the title with «(تابع)» and the table's head
            <div data-split="text"><h5>…</h5> … </div>       long text goes on between its paragraphs, lines and list items
        </x-print-pages>

    The server writes everything on one page; the script deals it out to pages once the Arabic fonts are in, because the
    fonts decide how much fits. <x-doc-page> and Printer wait for window.sheetReady. No line is ever cut off: a piece
    taller than a whole page makes its page taller, and if the script fails the document stays on one long page.
--}}
@props(['watermark' => null])
<style>
    .page { position: relative; display: flex; flex-direction: column; width: 794px; min-height: 1122px; padding: 44px 52px 30px; background: #fff; overflow-wrap: break-word; overflow-wrap: anywhere; overflow: hidden; }   /* hidden: the turned watermark is wider than the page */
    .pages.on .page { height: 1122px; }   /* A4 at 96 dpi is 1122.5: a page must never spill onto a second sheet */
    .pages.on .page.tall { height: auto; }
    .page .pb { flex: 1; min-height: 0; }
    .page .pf { display: flex; justify-content: space-between; margin-top: 6px; border-top: 1px solid #ddd; padding-top: 6px; font-size: 10.5px; color: #6f6f6f; }
    .page .wm { font-size: 110px; }
    .page .ph1 { display: flex; align-items: center; gap: 12px; margin-bottom: 10px; border-bottom: 3px double #b98948; padding-bottom: 10px; }
    .page .ph1 img { width: 58px; height: 58px; border-radius: 50%; }
    .page .ph1 .grow { flex: 1; min-width: 0; }
    .page .ph1 .bn { font: 28px/1.2 "Aref Ruqaa", serif; color: #771d36; }
    .page .ph1 .sm { font-size: 11.5px; font-weight: 400; }
    .page .ph1 .tt { text-align: left; font-weight: 700; font-size: 15px; line-height: 1.5; }
    .page h5 { margin: 10px 0 4px; border-bottom: 1px solid #ecdcc4; padding-bottom: 2px; font-size: 13px; color: #771d36; }
    .page table { width: 100%; border-collapse: collapse; font-size: 12px; }
    .page th, .page td { border: 1px solid #e0cfb4; padding: 3px 6px; text-align: start; vertical-align: top; }
    .page th { background: #faf1e2; font-weight: 600; }
    .page .kv2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 2px 18px; }
    .page .kv2 div { display: flex; gap: 6px; }
    .page .kv2 span { min-width: 92px; color: #6d5d52; }
    .page .kv2 b { min-width: 0; }
    .page .na { color: #6f6f6f; }
    .page .cut, .page .cut ul, .page .cut ol { margin-block: 0; }

    @media screen {
        body { background: #e6dccb; }   /* .docs behind the pages */
        .page { box-shadow: 0 8px 24px #0003; }
        .page + .page { margin-top: 16px; }
    }
    @media print {
        .page { break-inside: avoid; }
        .page + .page { break-before: page; }
    }
</style>
<div class="pages" data-pages>
    <div class="page">
        {{ $head }}
        <div class="pb">{{ $slot }}</div>
        <div class="pf"><span data-pn>صفحة 1 من 1</span><span data-issued>أُصدر {{ \App\Support\AmmanTime::dateTime(now()) }}</span></div>
        @if ($watermark)
            <div class="wm" data-watermark>{{ $watermark }}</div>
        @endif
    </div>
</div>
<script>
    (() => {
        const root = document.querySelector('[data-pages]');
        const written = root.innerHTML;

        const deal = () => {
            const first = root.querySelector('.page');
            const blocks = [...first.querySelector('.pb').children];
            first.querySelector('.pb').replaceChildren();
            const blank = first.cloneNode(true);

            let body = first.querySelector('.pb');
            const isTall = () => body.parentElement.classList.contains('tall');
            const over = () => isTall() || body.scrollHeight > body.clientHeight + 1;
            const grow = () => body.parentElement.classList.add('tall');
            const nextPage = () => {
                root.append(blank.cloneNode(true));
                body = root.lastElementChild.querySelector('.pb');
            };

            const whole = (block) => {
                body.append(block);
                if (! over()) return;
                if (body.firstElementChild !== block) { nextPage(); body.append(block); }
                if (over()) grow();
            };

            const split = (block) => {
                body.append(block);
                if (! over()) return;

                const rows = block.dataset.split === 'rows';
                const listOf = (part) => rows ? part.querySelector('tbody') : part.querySelector('h5').parentElement;
                const list = listOf(block);
                const items = rows ? [...list.children] : [...list.children].filter(e => ! ['H5', 'STYLE'].includes(e.tagName));
                if (! items.length) return whole(block);   // only a title
                const tail = [];   // what follows the table goes after its last row
                for (let e = rows ? block.querySelector('table').nextElementSibling : null; e; e = e.nextElementSibling) tail.push(e);
                [...items, ...tail].forEach(e => e.remove());
                const shell = block.cloneNode(true);

                let part = block, into = list, placed = [];
                for (const item of rows ? items : items.flatMap(pieces)) {
                    into.append(item);
                    if (! over()) { placed.push(item); continue; }

                    const moving = [item];
                    while (placed.length && placed[placed.length - 1].hasAttribute('data-heading')) moving.unshift(placed.pop());
                    if (placed.length) {
                        nextPage();
                        part = shell.cloneNode(true);
                        part.querySelector('h5').append(' (تابع)');
                        body.append(part);
                        into = listOf(part);
                    } else if (body.firstElementChild !== part) {   // none of it fits here: its title does not stay alone
                        nextPage();
                        body.append(part);
                    }
                    into.append(...moving);
                    if (over()) grow();
                    placed = moving;
                }
                part.append(...tail);
                if (tail.length && over()) { nextPage(); body.append(...tail); }
            };

            root.classList.add('on');
            blocks.forEach(b => b.dataset.split ? split(b) : whole(b));
            const pages = [...root.children];
            pages.forEach((p, i) => { p.querySelector('[data-pn]').textContent = `صفحة ${i + 1} من ${pages.length}`; });
        };

        /* long text in pieces that can stand alone: a paragraph, one line of it, or one list item with its number */
        const pieces = (el) => {
            const out = [];
            const wrap = (...nodes) => { const d = el.cloneNode(false); d.classList.add('cut'); d.append(...nodes); out.push(d); return d; };
            let loose = null;   // text outside paragraphs and lists, such as «الإلغاء:»
            for (const node of [...el.childNodes]) {
                if (/^[UO]L$/.test(node.nodeName)) {
                    [...node.children].forEach((li, i) => { const l = node.cloneNode(false); if (node.nodeName === 'OL') l.start = node.start + i; l.append(li); wrap(l); });
                    loose = null;
                } else if (node.nodeName === 'P') {
                    wrap(node);
                    loose = null;
                } else if (loose) loose.append(node);
                else if (node.textContent.trim() || node.nodeName === 'BR') loose = wrap(node);
            }
            const all = out.flatMap(d => d.querySelector('ul, ol') ? [d] : lines(d));
            // «الإلغاء:» alone on its line goes to the next page with the text under it
            if (all.length > 1 && all[0].children.length === 1 && all[0].firstElementChild.tagName === 'B' && all[0].textContent.trim() === all[0].firstElementChild.textContent.trim()) all[0].dataset.heading = '';
            return all;
        };

        const lines = (el) => {
            const out = [];
            for (let br; (br = el.querySelector('br')); br.remove()) {
                const range = document.createRange();
                range.setStart(el, 0);
                range.setEndBefore(br);
                const line = el.cloneNode(false);
                line.append(range.extractContents());
                if (! line.textContent.trim()) line.append('\u00a0');   // an empty line keeps its height
                out.push(line);
            }
            return el.textContent.trim() || ! out.length ? [...out, el] : out;
        };

        const run = () => {
            root.classList.remove('on');
            root.innerHTML = written;
            try {
                deal();
            } catch (e) {
                console.error(e);
                root.classList.remove('on');
                root.innerHTML = written;
            }
        };

        window.sheetReady = (async () => {
            root.getBoundingClientRect();   // the fonts start to load when the text is first laid out
            await Promise.race([document.fonts.ready, new Promise(r => setTimeout(r, 3000))]);
            run();
            if (document.fonts.status === 'loading') document.fonts.ready.then(run);   // slow fonts: dealt out again when they come
        })();
    })();
</script>
