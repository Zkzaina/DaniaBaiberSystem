/* Dania Baibars: the landing front of WEB-01 («صفحة الهبوط», 30-12-2026), ported from Zeina's landing page. Plain JavaScript,
   with no Alpine and no Livewire: the page is drawn on the server (site.landing) and this file only moves it. What it needs
   from the system (the packages and their photos, the tones, the branches and their WhatsApp links, its texts) is the JSON
   in #landing-data. It sends nothing to the system: the request becomes a WhatsApp message for the chosen branch (A-95). */
(() => {
    'use strict';

    const data = JSON.parse(document.getElementById('landing-data').textContent);
    const $ = (id) => document.getElementById(id);
    const all = (query, root = document) => Array.from(root.querySelectorAll(query));
    const rtl = document.documentElement.dir === 'rtl';
    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    // a visitor who asked her device to save data, or whose connection is slow, starts the film herself (the game is always hers to start)
    const thrifty = !! navigator.connection && (navigator.connection.saveData === true || /^(slow-2g|2g|3g)$/.test(navigator.connection.effectiveType || ''));
    const number = (n) => n.toLocaleString(data.lang === 'ar' ? 'ar-EG' : 'en-US');

    /** A text of lang website.landing.js, with its values in place of :name. */
    const t = (key, values = {}) => Object.entries(values).reduce(
        (text, [name, value]) => text.replace(new RegExp(':' + name + '\\b', 'g'), () => value),
        data.t[key] || '',
    );

    /* ---------- the menu: «القائمة» on a phone, «المزيد» in the row, and the entry of the part on screen ---------- */

    const menu = $('menu');
    const nav = $('nav');
    const links = all('a[href^="#"]', nav);
    /** A button that opens what it holds: a press anywhere else, Escape, or the focus leaving the two closes it again. */
    const opens = (button, held) => {
        const close = () => button.setAttribute('aria-expanded', 'false');
        button.addEventListener('click', () => button.setAttribute('aria-expanded', String(button.getAttribute('aria-expanded') !== 'true')));
        document.addEventListener('click', (e) => { if (! button.contains(e.target)) close(); });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && button.getAttribute('aria-expanded') === 'true') {
                close();
                button.focus();
            }
        });
        document.addEventListener('focusin', (e) => { if (! held.contains(e.target) && e.target !== button) close(); });
    };
    opens(menu, nav);
    // «المزيد» in the row: the website's other pages open under it (under «القائمة» they are entries like the others)
    if ($('more')) opens($('more'), $('morePages'));

    const sections = all('main > section');
    function currentNav() {
        let active = 'home';
        for (const section of sections) {
            if (section.getBoundingClientRect().top < innerHeight * .38) active = section.id;
        }
        if (scrollY + innerHeight >= document.documentElement.scrollHeight - 5) active = 'contact';
        if (active === 'details') active = 'packages';   // the chosen package belongs to «الباقات»
        links.forEach((a) => (a.hash === '#' + active ? a.setAttribute('aria-current', 'location') : a.removeAttribute('aria-current')));
    }

    /* ---------- the line that follows the scroll, and the parts that rise into view ---------- */

    const bar = document.querySelector('.cinema-progress');
    const progress = () => { bar.style.width = (100 * scrollY / Math.max(1, document.documentElement.scrollHeight - innerHeight)) + '%'; };

    let waiting = false;
    addEventListener('scroll', () => {
        if (waiting) return;
        waiting = true;
        requestAnimationFrame(() => {
            waiting = false;
            currentNav();
            progress();
        });
    }, { passive: true });
    currentNav();
    progress();

    const reveals = all('.cinema-reveal');
    if ('IntersectionObserver' in window && reveals.length) {
        document.documentElement.classList.add('cinema-ready');
        const watcher = new IntersectionObserver((entries) => entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('seen');
                watcher.unobserve(entry.target);
            }
        }), { threshold: .12 });
        reveals.forEach((el) => watcher.observe(el));
    }

    /* ---------- the film ---------- */

    // The film is not asked for with the page: its first picture shows at once, and the film starts when the page is all
    // there, so it never holds the page back. It plays only while it is on the screen and the page is in front. A visitor
    // whose device asks for less motion, who saves data or whose connection is slow starts it herself; one who stopped
    // it or turned its sound on decides from then on. While the game runs, the film rests: the two never draw together.
    let gameRuns = false;
    let filmRests = () => {}, filmGoesOn = () => {};
    const film = document.querySelector('.frame video[data-autoplay]');
    if (film && ! reduced && ! thrifty && 'IntersectionObserver' in window) {
        let ours = true;       // it still plays by itself: the visitor has not taken it over
        let onScreen = false;
        let loaded = document.readyState === 'complete';
        let rests = 0;         // the stops of this page that «pause» has not told of yet
        const play = () => { if (ours && loaded && onScreen && ! gameRuns && ! document.hidden && film.paused) film.play().catch(() => {}); };
        const rest = () => { if (ours && ! film.paused) { rests++; film.pause(); } };
        filmRests = rest;
        filmGoesOn = play;
        film.addEventListener('pause', () => { if (rests) rests--; else ours = false; });
        film.addEventListener('volumechange', () => { if (! film.muted) ours = false; });
        new IntersectionObserver((entries) => entries.forEach((e) => {
            onScreen = e.intersectionRatio >= .25;
            if (onScreen) play(); else rest();
        }), { threshold: .25 }).observe(film);
        document.addEventListener('visibilitychange', () => { if (document.hidden) rest(); else play(); });
        if (! loaded) addEventListener('load', () => { loaded = true; play(); }, { once: true });
    }

    /* ---------- the strip of «أفكار الديكور» ---------- */

    const strip = $('strip');
    if (strip) {
        const prev = $('sPrev');
        const next = $('sNext');
        const side = rtl ? -1 : 1;   // in Arabic the strip goes from right to left, so its scroll is counted below zero
        const controls = () => {
            const at = strip.scrollLeft * side;
            prev.disabled = at <= 2;
            next.disabled = at >= strip.scrollWidth - strip.clientWidth - 2;
        };
        const shift = (cards) => {
            const step = strip.firstElementChild.getBoundingClientRect().width + parseFloat(getComputedStyle(strip).columnGap);
            strip.scrollTo({ left: (Math.round(strip.scrollLeft * side / step) + cards) * step * side, behavior: 'instant' });
        };
        prev.addEventListener('click', () => shift(-1));
        next.addEventListener('click', () => shift(1));
        strip.addEventListener('scroll', controls, { passive: true });
        if ('ResizeObserver' in window) new ResizeObserver(controls).observe(strip);
    }

    /* ---------- the packages: the chosen one, its photos, and «لون الديكور» ---------- */

    const boards = all('[data-board]');
    let current = data.chosen;   // the package on show
    let shot = 0;                // its photo on show
    let tone = null;             // the tone tried on the photos; null leaves them as they are

    const toneName = () => (tone === null ? t('tone_as_is') : data.tones[tone].name);
    const photoTitle = (pack, index) => t('photo_of', { number: String(index + 1), name: pack.name })
        + (tone === null ? '' : ' · ' + toneName());

    // Each tone is five steps from dark to light; a pixel's red picks its place among them. The first tone is the photos'
    // own (wine), so it has no steps.
    const ramps = [null,
        ['01100e', '083e31', '136044', '31906c', '7bc19b'],
        ['200f19', '95506a', 'df8aa6', 'f4acc4', 'ffd8e1'],
        ['1b130b', '79501e', 'b78437', 'e2b865', 'fff0bf'],
        ['1f1c19', 'a79b8d', 'e1d7c8', 'f6eee1', 'fffdf8'],
        ['080d23', '162957', '22439a', '3666cf', '819feb']];
    const tables = ramps.map((steps) => {
        if (! steps) return null;
        const rgb = steps.map((hex) => [0, 2, 4].map((i) => parseInt(hex.substring(i, i + 2), 16)));

        return Array.from({ length: 256 }, (_, i) => {
            const z = i * 4 / 255;
            const n = Math.min(3, Math.floor(z));

            return rgb[n].map((x, j) => x * (1 - (z - n)) + rgb[n + 1][j] * (z - n));
        });
    });

    const LONGEST = 1280;        // a larger picture is read smaller: a phone has little memory
    const KEPT = 24;             // recoloured pictures kept, the oldest dropped first
    const sources = new Map();   // «package_photo» => its picture, loaded apart so that it can be read
    const coloured = new Map();  // «package_photo_tone» => the recoloured picture
    let readable = true;         // false once the browser refused to let a picture be read: the photos then stay as they are
    const limit = (x) => Math.min(1, Math.max(0, x));

    /**
     * A photo with its wine parts in the chosen tone, as the design does it: only the pixels whose red leads (the fabric and
     * the flowers of the decor) change, and skin, stone, leaves and brass stay. null until the picture has arrived.
     */
    function recolour(id, address) {
        const key = id + '_' + tone;
        if (coloured.has(key)) return coloured.get(key);
        let picture = sources.get(id);
        if (! picture) {
            picture = new Image();
            picture.addEventListener('load', refresh, { once: true });
            picture.src = address;
            sources.set(id, picture);
        }
        if (! picture.complete || ! picture.naturalWidth) return null;

        const scale = Math.min(1, LONGEST / Math.max(picture.naturalWidth, picture.naturalHeight));
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(picture.naturalWidth * scale);
        canvas.height = Math.round(picture.naturalHeight * scale);
        let result = null;
        try {
            const context = canvas.getContext('2d', { willReadFrequently: true });
            context.drawImage(picture, 0, 0, canvas.width, canvas.height);
            const pixels = context.getImageData(0, 0, canvas.width, canvas.height);
            const buf = pixels.data;
            const table = tables[tone];
            for (let i = 0; i < buf.length; i += 4) {
                const r = buf[i];
                const g = buf[i + 1];
                const b = buf[i + 2];
                const lead = r - g;
                if (lead < 4 || r < b * .84) continue;
                const ratio = (g - b) / lead;
                if (ratio > .30) continue;
                const mask = limit((.30 - ratio) * 5.8) * limit((1.32 + ratio) * 3.8) * limit((lead - 3) / 16) * limit((lead / r - .03) * 5);
                const base = table[r];
                const fade = Math.max(0, (g - 13) / 245);
                for (let j = 0; j < 3; j++) {
                    buf[i + j] += mask * (base[j] + (254 - base[j]) * fade - buf[i + j]);
                }
            }
            context.putImageData(pixels, 0, 0);
            result = canvas.toDataURL('image/jpeg', .956);
        } catch (e) {
            readable = false;
        }
        canvas.width = canvas.height = 0;
        if (result) {
            if (coloured.size >= KEPT) coloured.delete(coloured.keys().next().value);
            coloured.set(key, result);
        }

        return result;
    }

    /** Shows a package photo (an <img class="colorpic" data-pack data-shot>) in the chosen tone. */
    function paint(img) {
        const photo = (data.packages[img.dataset.pack] || { shots: [] }).shots[img.dataset.shot];
        if (! photo) return;
        const id = img.dataset.pack + '_' + img.dataset.shot;
        const key = id + '_' + (tone === null ? 'as-is' : tone);
        if (img.dataset.key === key) return;
        const changes = readable && tone !== null && tables[tone] !== null;
        const address = (changes && recolour(id, photo.src)) || photo.src;
        if (! changes || address !== photo.src) img.dataset.key = key;   // until its picture has arrived, it is asked again
        if (img.getAttribute('src') !== address) img.src = address;
    }

    // one photo each frame, the nearest to the middle of the screen first; a newer round stops the older one
    let round = 0;
    function refresh() {
        const run = ++round;
        const middle = (img) => Math.abs(img.getBoundingClientRect().top - innerHeight / 2);
        const photos = all('img.colorpic').filter((img) => ! img.closest('[hidden]')).sort((a, b) => middle(a) - middle(b));
        const step = () => {
            if (run !== round || ! photos.length) return;
            paint(photos.shift());
            if (photos.length) requestAnimationFrame(step);
        };
        step();
    }

    /** A photo of the chosen package in its large place. */
    function frame(index) {
        const pack = data.packages[current];
        const board = boards[current];
        if (! pack || ! board) return;
        shot = index;
        const large = board.querySelector('.dimg');
        if (large && large.tagName === 'IMG') {
            large.dataset.shot = index;
            large.alt = photoTitle(pack, index);
            paint(large);
        }
        all('[data-shot-pick]', board).forEach((b) => b.setAttribute('aria-pressed', String(+b.dataset.shotPick === index)));
    }

    function setTone(chosen) {
        tone = chosen;
        all('[data-tone]').forEach((b) => b.setAttribute('aria-pressed', String(tone !== null && +b.dataset.tone === tone)));
        if ($('defaultTones')) $('defaultTones').setAttribute('aria-pressed', String(tone === null));
        all('.toneLabel').forEach((label) => { label.textContent = t('tone_note', { tone: toneName() }); });
        if ($('bookColor')) $('bookColor').value = tone === null ? '' : String(tone);
        frame(shot);
        refresh();
        summary();
    }

    function choose(index, scroll = true) {
        if (! data.packages[index]) return;
        current = index;
        boards.forEach((board, i) => { board.hidden = i !== index; });
        all('[data-plan]').forEach((b) => b.setAttribute('aria-pressed', String(+b.dataset.plan === index)));
        all('.plan').forEach((card) => card.classList.toggle('chosen', +card.dataset.p === index));
        if ($('bookPackage')) $('bookPackage').value = String(index);
        const recap = $('recap');
        if (recap) {
            recap.hidden = ! data.packages[index].shots.length;
            recap.dataset.pack = index;
        }
        frame(0);
        refresh();
        summary();
        if (scroll) $('details').scrollIntoView({ behavior: 'auto' });
    }

    all('[data-choose]').forEach((b) => b.addEventListener('click', () => choose(+b.dataset.choose)));
    all('[data-plan]').forEach((b) => b.addEventListener('click', () => choose(+b.dataset.plan)));   // the names above the cards
    all('[data-shot-pick]').forEach((b) => b.addEventListener('click', () => frame(+b.dataset.shotPick)));
    all('[data-tone]').forEach((b) => b.addEventListener('click', () => setTone(+b.dataset.tone)));
    if ($('defaultTones')) $('defaultTones').addEventListener('click', () => setTone(null));

    /* ---------- the enlarged photo: of «أفكار الديكور», or of the chosen package ---------- */

    const viewer = $('viewer');
    const cards = all('[data-idea]');
    let showPlan = () => {};
    if (viewer) {
        const lens = $('lens');
        const view = $('view');
        const zoom = $('magnify');
        let at = 0;
        let ofPackage = false;

        const magnify = (on) => {
            if (on) {
                const fitted = Math.min(lens.clientWidth, lens.clientHeight * view.naturalWidth / view.naturalHeight);
                lens.style.setProperty('--double', fitted * 2.6 + 'px');
            }
            lens.classList.toggle('big', on);
            zoom.textContent = t(on ? 'unzoom' : 'zoom');
            zoom.setAttribute('aria-pressed', String(on));
            lens.scrollTop = on ? (lens.scrollHeight - lens.clientHeight) / 2 : 0;
            lens.scrollLeft = on ? (lens.scrollWidth - lens.clientWidth) / 2 : 0;
        };

        // the picture the page already shows comes at once, then the photo in its full size when it has arrived
        const put = (shown, full, alt) => {
            view.alt = alt;
            view.src = shown;
            view.dataset.full = full || '';
            if (full && full !== shown) {
                const large = new Image();
                large.addEventListener('load', () => { if (view.dataset.full === full) view.src = full; });
                large.src = full;
            }
        };

        const show = (index) => {
            if (ofPackage) {
                const pack = data.packages[current];
                at = (index + pack.shots.length) % pack.shots.length;
                frame(at);
                const large = boards[current].querySelector('.dimg');
                const recoloured = readable && tone !== null && tables[tone] !== null;   // as paint() decides it
                put(large.src, recoloured ? null : pack.shots[at].full, large.alt);   // a recoloured photo has no larger size
                $('vTitle').textContent = photoTitle(pack, at);
                $('count').textContent = t('count', { n: number(at + 1), total: number(pack.shots.length) });
            } else {
                at = (index + cards.length) % cards.length;
                const img = cards[at].querySelector('img');
                put(img.currentSrc || img.src, cards[at].dataset.full, img.alt);
                $('vTitle').textContent = cards[at].querySelector('.name').textContent;
                $('count').textContent = t('count', { n: number(at + 1), total: number(cards.length) });
            }
            magnify(false);
        };
        const open = (index, plan) => {
            ofPackage = plan;
            show(index);
            viewer.showModal();
        };

        cards.forEach((card, i) => card.addEventListener('click', () => open(i, false)));
        showPlan = () => { if (data.packages[current] && data.packages[current].shots.length) open(shot, true); };
        $('vClose').addEventListener('click', () => viewer.close());
        $('vPrev').addEventListener('click', () => show(at - 1));
        $('vNext').addEventListener('click', () => show(at + 1));
        view.addEventListener('click', () => magnify(! lens.classList.contains('big')));
        zoom.addEventListener('click', () => magnify(! lens.classList.contains('big')));
        // the arrow that points the way the page reads brings the next photo; while enlarged the arrows move the photo
        viewer.addEventListener('keydown', (e) => {
            if (! lens.classList.contains('big') && ['ArrowLeft', 'ArrowRight'].includes(e.key)) {
                e.preventDefault();
                show(at + (e.key === (rtl ? 'ArrowLeft' : 'ArrowRight') ? 1 : -1));
            }
        });
        viewer.addEventListener('click', (e) => { if (e.target === viewer) viewer.close(); });   // a click beside the photo
    }
    all('[data-expand]').forEach((b) => b.addEventListener('click', () => showPlan()));

    /* ---------- the request: written here as a WhatsApp message, and never sent to the system ---------- */

    const form = $('request');
    const status = $('requestStatus');
    const message = $('message');
    const copy = $('copy');
    const field = (id) => ($(id) ? $(id).value.trim() : '');
    const extras = () => all('.options input:checked').map((box) => box.value);
    const latin = (text) => text.replace(/[٠-٩]/g, (d) => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/[۰-۹]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d));
    const priceLine = (pack) => (pack.price ? t('package_price', { price: pack.price }) : t('ask_price'));
    let occasion = '';   // the «خدماتنا» tile the visitor came through, if she did

    /** The WhatsApp chat of the chosen branch; a branch with no number of its own has the public one (SET-12 «التواصل»). */
    function chat() {
        const branch = data.branches.find((b) => String(b.id) === field('branch'));

        return (branch ? branch.chat : null) || data.chat;
    }

    /** A change in the request hides the message written before it. */
    function resetRequest() {
        if (! form) return;
        message.hidden = copy.hidden = true;
        status.textContent = t(chat() ? 'status_wa' : 'status_copy');
    }

    /** The chosen package beside the request: its name, its tone and its price. */
    function summary() {
        resetRequest();
        const pack = data.packages[current];
        if (! pack || ! $('selectedText')) return;
        $('selectedText').textContent = (occasion ? occasion + ' · ' : '') + pack.name + (tone === null ? '' : ' · ' + toneName());
        $('bookTotal').textContent = priceLine(pack) + (extras().length ? ' · ' + extras().join(t('list')) : '');
    }

    // «خدماتنا»: a tile leads to the packages (its link), and the request remembers which occasion was asked for, so the
    // branch reads it in the message. The packages themselves are the same for every occasion: a package has no occasion.
    const tiles = all('[data-tile]');
    tiles.forEach((tile) => tile.addEventListener('click', () => {
        occasion = tile.textContent.trim();
        tiles.forEach((other) => other.classList.toggle('on', other === tile));
        summary();
    }));

    if (form) {
        form.addEventListener('input', summary);
        if ($('bookPackage')) $('bookPackage').addEventListener('change', (e) => choose(+e.target.value, false));
        if ($('bookColor')) $('bookColor').addEventListener('change', (e) => setTone(e.target.value === '' ? null : +e.target.value));
        // the number of guests in any digits, kept as Latin ones
        $('guests').addEventListener('input', (e) => {
            const digits = latin(e.target.value).replace(/\D/g, '');
            if (digits !== e.target.value) e.target.value = digits;
        });

        form.addEventListener('submit', (e) => {
            e.preventDefault();
            const pack = data.packages[current];
            const branch = $('branch') && $('branch').selectedOptions[0] ? $('branch').selectedOptions[0].textContent.trim() : '';
            message.value = [
                t('msg_title', { brand: data.brand }),
                occasion && t('msg_occasion', { occasion }),
                pack && t('msg_package', { name: pack.name }),
                pack && pack.price && t('msg_price', { price: pack.price }),
                pack && data.tones.length && t('msg_tone', { tone: toneName() }),
                branch && t('msg_branch', { branch }),
                field('date') && t('msg_date', { date: field('date').split('-').reverse().join('/') }),
                field('guests') && t('msg_guests', { count: field('guests') }),
                extras().length && t('msg_extras', { list: extras().join(t('list')) }),
                field('notes') && t('msg_notes', { notes: field('notes') }),
            ].filter(Boolean).join('\n');
            message.hidden = copy.hidden = false;
            const link = chat();
            if (link) {
                window.open(link + '?text=' + encodeURIComponent(message.value), '_blank', 'noopener');
            }
            status.textContent = t(link ? 'status_opened' : 'status_ready');
        });

        copy.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(message.value);
                status.textContent = t('status_copied');
            } catch (e) {
                message.select();
                status.textContent = t('status_select');
            }
        });
    }

    if (data.packages.length) {
        choose(current, false);
    }

    /* ---------- the game: it is shown inside the page, in a frame that is loaded when the visitor asks for it ---------- */

    // The game is heavy: its page weighs more than all the rest of this one, and it draws in this page's own thread, so
    // while it is open the whole page waits for it (measured on 2027-01-01: the page alone draws a picture every 17 ms;
    // with the game open it stood still for seconds at a time, also after the game had left the screen). So:
    // - it is asked for only when the visitor presses the button in its box. Passing by, stopping at it and the links
    //   to its part cost nothing;
    // - the film rests while the game runs;
    // - when the visitor has left it, it is closed: its frame is taken out of the page and an empty one put in its
    //   place, so nothing of it is left running, and its box offers it again. A game that is opened again starts anew.
    const stage = document.querySelector('.studio-stage');
    const offer = $('studioStart');
    let game = $('studioFrame');
    if (game && stage && offer) {
        const LEAVE = 1200;   // ms out of sight before it is closed: a short slip of the finger does not cost her the game
        const EASE = 430;     // px: the narrowest screen the game is at ease in (its tools beside the model, its lists whole)
        const SMALLEST = .78; // it is never shown smaller than this: its smallest words must stay readable
        // The game is given a screen at least EASE wide and shown smaller by the same measure (see #studioFrame in the styles).
        const fit = () => stage.style.setProperty('--fit', String(Math.max(SMALLEST, Math.min(1, stage.clientWidth / EASE))));
        fit();
        if ('ResizeObserver' in window) new ResizeObserver(fit).observe(stage);
        else addEventListener('resize', fit);
        let seen = true;      // is its box on the screen
        let leaving = 0;
        let shown = 0;
        const open = () => game.hasAttribute('src');
        // Until it is closed it is told to be quiet the moment it is out of sight or the page is behind another: this
        // page's own messages, and «s3d-pause», the word Zeina's henna studio listens for (it stops its music).
        const tell = (type) => {
            if (! open() || ! game.contentWindow) return;
            game.contentWindow.postMessage({ type }, location.origin);
            if (type === 'studio:pause') game.contentWindow.postMessage('s3d-pause', location.origin);
        };
        const ready = () => { clearInterval(shown); stage.classList.add('ready'); };
        const load = () => {
            if (open()) return;
            offer.hidden = true;
            gameRuns = true;
            filmRests();
            stage.classList.add('loading');   // the waiting mark turns only while something is on its way; the box grows to the game's size
            stage.scrollIntoView({ block: 'start' });
            game.addEventListener('load', ready, { once: true });
            game.src = game.dataset.src;
            // the waiting mark goes as soon as the game's page shows something of its own: a large game says itself that it is loading
            shown = setInterval(() => {
                const page = game.contentDocument;   // null when the page is not ours to look into: the mark then waits for the load
                if (page && page.URL !== 'about:blank' && page.body && page.body.firstElementChild) ready();
            }, 200);
            game.focus({ preventScroll: true });
        };
        const close = () => {
            if (! open()) return;
            clearInterval(shown);
            const empty = game.cloneNode(false);   // a new frame, not a new address in the old one: nothing is added to «back»
            empty.removeAttribute('src');
            game.replaceWith(empty);
            game = empty;
            // the box goes back to its short invitation. When it stands above what she is reading, a browser that does not
            // hold her place by itself (Safari) is moved by what the box gave back, so the page does not jump under her
            const tall = stage.offsetHeight;
            stage.classList.remove('loading', 'ready');
            const back = tall - stage.offsetHeight;
            if (back > 0 && stage.getBoundingClientRect().bottom < 0 && ! (window.CSS && CSS.supports('overflow-anchor', 'auto'))) {
                scrollBy({ top: -back, behavior: 'instant' });
            }
            offer.hidden = false;
            gameRuns = false;
            filmGoesOn();
        };

        offer.hidden = false;
        offer.addEventListener('click', load);
        if ('IntersectionObserver' in window) {
            new IntersectionObserver((entries) => entries.forEach((e) => {
                seen = e.isIntersecting;
                clearTimeout(leaving);
                if (seen) tell('studio:resume');
                else if (open() && ! document.fullscreenElement) {   // a game that fills the screen is being played
                    tell('studio:pause');
                    leaving = setTimeout(close, LEAVE);
                }
            })).observe(stage);
        }
        document.addEventListener('visibilitychange', () => tell(document.hidden || ! seen ? 'studio:pause' : 'studio:resume'));

        // the game sends the visitor to the request; only our own frame is listened to
        addEventListener('message', (e) => {
            if (e.origin !== location.origin || e.source !== game.contentWindow || ! e.data) return;
            if (e.data.type === 'studio:book') {
                ($('booking') || $('contact')).scrollIntoView();
            }
        });
    }
})();
