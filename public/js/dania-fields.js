/* Dania Baibars System: amount, phone, date and time fields (EN-01b).
 * CMP-07 amount, CMP-08 phone, CMP-09 date and time. The same rules as the server classes
 * App\Support\Money, Phone and AmmanTime; the server always checks again on saving.
 * Behaviour follows the prototype (UI.checkAmount, U.parsePhone, UI.dateField / openPicker, UI.timeField).
 * Loaded after dania.js; adds its functions to window.Dania.
 */
(function () {
    'use strict';

    const D = window.Dania;
    const pad = (n) => String(n).padStart(2, '0');
    const latin = (s) => String(s ?? '').replace(/[٠-٩]/g, d => d.charCodeAt(0) - 0x660).replace(/[۰-۹]/g, d => d.charCodeAt(0) - 0x6f0);

    /* a field's error under it (CMP-14); the server sends the same text on saving */
    const fieldError = (input, text) => {
        const f = input.closest('.f');
        if (!f) return;
        f.classList.toggle('bad', !!text);
        const box = f.querySelector('.ferr');
        if (box) box.textContent = text || '';
    };

    /* On leaving a field: show its format error, or clear only an error of that same check.
       Another error (from the server, or E-007 after C-004) stays until the next save, so the
       page does not shift under the user's click. */
    const formatError = (input, codes, failed) => {
        const box = input.closest('.f') && input.closest('.f').querySelector('.ferr');
        if (failed) return fieldError(input, D.msg(failed));
        const shown = box ? box.textContent.trim() : '';
        if (!shown || codes.some(c => D.msg(c) === shown)) fieldError(input, '');
    };

    /* a value changed by the script still reaches Livewire's wire:model */
    const setValue = (input, v) => {
        if (input.value === v) return;
        input.value = v;
        input.dispatchEvent(new Event('input', { bubbles: true }));
    };

    /* ---------- CMP-07 amount: stored as whole fils ---------- */
    const parseAmount = (s) => {
        const v = latin(s).trim().replace(/[,٬\s]/g, '').replace('٫', '.');
        const m = /^(\d{1,9})(?:\.(\d{1,3}))?$/.exec(v);
        return m ? Number(m[1]) * 1000 + Number((m[2] || '').padEnd(3, '0')) : null;
    };

    const money = (fils) => {
        const neg = fils < 0;
        fils = Math.abs(fils);
        const dinars = Math.floor(fils / 1000), rest = fils % 1000;
        return (neg ? '−' : '') + String(dinars).replace(/\B(?=(\d{3})+(?!\d))/g, ',')
            + (rest ? '.' + String(rest).padStart(3, '0') : '') + ' د.أ';
    };

    const checkAmount = (input) => {
        const fmt = input.closest('.f') && input.closest('.f').querySelector('[data-fmt]');
        const v = input.value.trim();
        if (!v) { formatError(input, ['E-003', 'E-004']); if (fmt) fmt.textContent = ''; return null; }
        const zero = input.dataset.amount === 'zero';
        const fils = parseAmount(v);
        const ok = fils !== null && (zero || fils > 0);
        formatError(input, ['E-003', 'E-004'], ok ? null : (zero ? 'E-004' : 'E-003'));
        if (fmt) fmt.textContent = ok ? money(fils) : '';
        if (ok) setValue(input, v.replace(/,/g, ''));
        return ok ? fils : null;
    };

    /* ---------- CMP-08 phone: stored as 962…, shown as 079 123 4567 ---------- */
    const parsePhone = (raw) => {
        const s = latin(raw).replace(/[\s\-()]/g, '');
        if (/^07\d{8}$/.test(s)) return '962' + s.slice(1);
        if (/^7\d{8}$/.test(s)) return '962' + s;
        if (/^\+9627\d{8}$/.test(s)) return s.slice(1);
        if (/^009627\d{8}$/.test(s)) return s.slice(2);
        if (/^\+\d{8,15}$/.test(s)) return s.slice(1);
        return null;
    };

    const fmtPhone = (p) => {
        if (!p) return '';
        if (/^9627\d{8}$/.test(p)) { const l = '0' + p.slice(3); return l.slice(0, 3) + ' ' + l.slice(3, 6) + ' ' + l.slice(6); }
        return '+' + p;
    };

    const checkPhone = (input) => {
        const v = input.value.trim();
        if (!v) { formatError(input, ['E-002']); return null; }
        const p = parsePhone(v);
        formatError(input, ['E-002'], p ? null : 'E-002');
        if (p) setValue(input, fmtPhone(p));
        return p;
    };

    /* ---------- CMP-09 date: dd/mm/yyyy, calendar with Jordan's month names, week from Saturday ---------- */
    const MONTHS = ['كانون الثاني', 'شباط', 'آذار', 'نيسان', 'أيار', 'حزيران', 'تموز', 'آب', 'أيلول', 'تشرين الأول', 'تشرين الثاني', 'كانون الأول'];
    const WEEK = ['السبت', 'الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة'];

    /* today in Amman, whatever the device's own time zone (FSD §7.3) */
    const ammanToday = () => {
        const p = Object.fromEntries(new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Amman', year: 'numeric', month: '2-digit', day: '2-digit' })
            .formatToParts(new Date()).map(x => [x.type, x.value]));
        return p.year + '-' + p.month + '-' + p.day;
    };

    /* «26/12/2026» → «2026-12-26», or null */
    const parseDate = (s) => {
        const m = /^(\d{1,2})\/(\d{1,2})\/(\d{4})$/.exec(latin(s).trim());
        if (!m) return null;
        const d = new Date(Date.UTC(+m[3], +m[2] - 1, +m[1]));
        return d.getUTCDate() === +m[1] && d.getUTCMonth() === +m[2] - 1 ? m[3] + '-' + pad(m[2]) + '-' + pad(m[1]) : null;
    };
    const fmtDate = (ymd) => { const [y, mo, d] = ymd.split('-'); return d + '/' + mo + '/' + y; };

    const checkDate = (input) => {
        const v = input.value.trim();
        if (!v) { formatError(input, ['E-005']); return null; }
        const d = parseDate(v);
        formatError(input, ['E-005'], d ? null : 'E-005');
        if (d) setValue(input, fmtDate(d));
        return d;
    };

    const closePickers = () => document.querySelectorAll('.dpop').forEach(x => x.remove());

    const openPicker = (input) => {
        closePickers();
        const today = ammanToday();
        let cur = parseDate(input.value) || today;
        let y = +cur.slice(0, 4), m = +cur.slice(5, 7) - 1;

        const pop = document.createElement('div');
        pop.className = 'dpop card';
        pop.setAttribute('role', 'dialog');
        pop.setAttribute('aria-label', 'اختيار التاريخ');

        const draw = () => {
            const first = (new Date(Date.UTC(y, m, 1)).getUTCDay() + 1) % 7; // columns start on Saturday
            const days = new Date(Date.UTC(y, m + 1, 0)).getUTCDate();
            const ymd = (d) => y + '-' + pad(m + 1) + '-' + pad(d);
            let cells = '';
            for (let i = 0; i < first; i++) cells += '<span></span>';
            for (let d = 1; d <= days; d++) {
                cells += '<button type="button" data-d="' + d + '" class="' + (ymd(d) === cur ? 'sel ' : '') + (ymd(d) === today ? 'today' : '') + '"'
                    + (ymd(d) === cur ? ' aria-current="date"' : '') + '>' + d + '</button>';
            }
            const chev = '<svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>';
            pop.innerHTML = '<div class="dpop-h"><button type="button" class="ib" data-m="-1" aria-label="الشهر السابق">' + chev + '</button>'
                + '<b data-month>' + MONTHS[m] + ' ' + y + '</b>'
                + '<button type="button" class="ib next" data-m="1" aria-label="الشهر التالي">' + chev + '</button></div>'
                + '<div class="cal">' + WEEK.map(w => '<div class="wd">' + w.slice(0, 3) + '</div>').join('') + cells + '</div>';
        };
        draw();

        pop.addEventListener('click', (e) => {
            const b = e.target.closest('button');
            if (!b) return;
            if (b.dataset.m) {
                m += +b.dataset.m;
                if (m < 0) { m = 11; y--; }
                if (m > 11) { m = 0; y++; }
                draw();
            } else if (b.dataset.d) {
                cur = y + '-' + pad(m + 1) + '-' + pad(b.dataset.d);
                setValue(input, fmtDate(cur));
                input.dispatchEvent(new Event('change', { bubbles: true }));
                formatError(input, ['E-005']);
                closePickers();
                input.focus();
            }
        });
        pop.addEventListener('keydown', (e) => { if (e.key === 'Escape') { e.stopPropagation(); closePickers(); input.focus(); } });

        input.closest('.dp').appendChild(pop);
        (pop.querySelector('.sel') || pop.querySelector('.today') || pop.querySelector('[data-d]')).focus();
    };

    /* ---------- CMP-09 time: 12 hours (ص/م), 15-minute list, or typed ---------- */
    /* «7:30 م», «7 م», «19:30» → «19:30», or null */
    const parseTime = (s) => {
        const m = /^(\d{1,2})(?::(\d{2}))?\s*(ص|م)?$/.exec(latin(s).trim());
        if (!m) return null;
        let h = +m[1];
        const mi = +(m[2] || 0);
        if (mi > 59) return null;
        if (m[3]) {
            if (h < 1 || h > 12) return null;
            h = h % 12 + (m[3] === 'م' ? 12 : 0);
        } else if (h > 23) return null;
        return pad(h) + ':' + pad(mi);
    };
    const fmtTime = (t) => { let [h, mi] = t.split(':').map(Number); const ap = h >= 12 ? 'م' : 'ص'; h = h % 12 || 12; return h + ':' + pad(mi) + ' ' + ap; };

    const checkTime = (input) => {
        const v = input.value.trim();
        if (!v) { formatError(input, ['E-006']); return null; }
        const t = parseTime(v);
        formatError(input, ['E-006'], t ? null : 'E-006');
        if (t) setValue(input, fmtTime(t));
        return t;
    };

    /* An end time not after its start asks C-004 (as the prototype does on leaving the end field).
       Resolves true for «نعم، في اليوم التالي»; false for «تعديل الوقت», which puts E-007 under the end field. */
    const askNextDay = (endInput) => new Promise((resolve) => {
        D.confirm({
            code: 'C-004', title: 'وقت النهاية',
            then: () => { if (endInput) fieldError(endInput, ''); resolve(true); },
            onCancel: () => { if (endInput) { fieldError(endInput, D.msg('E-007')); endInput.focus(); } resolve(false); },
        });
    });

    /* ---------- wiring: check each field when the user leaves it ---------- */
    document.addEventListener('blur', (e) => {
        const i = e.target;
        if (!i.matches) return;
        if (i.matches('[data-amount]')) checkAmount(i);
        else if (i.matches('[data-phone]')) checkPhone(i);
        else if (i.matches('[data-time]')) checkTime(i);
        else if (i.matches('[data-date]') && !document.querySelector('.dpop')) checkDate(i);
    }, true);

    document.addEventListener('click', (e) => {
        const b = e.target.closest('[data-dpick]');
        if (b) { const input = document.getElementById(b.dataset.dpick); if (input) openPicker(input); return; }
        // a month button is redrawn on click, so its target is no longer in the page: still inside
        if (e.target.isConnected && !e.target.closest('.dpop')) closePickers();
    });

    Object.assign(window.Dania, {
        parseAmount, money, parsePhone, fmtPhone, parseDate, fmtDate, parseTime, fmtTime, askNextDay,
        checkField: (input) => {
            if (input.matches('[data-amount]')) return checkAmount(input);
            if (input.matches('[data-phone]')) return checkPhone(input);
            if (input.matches('[data-date]')) return checkDate(input);
            if (input.matches('[data-time]')) return checkTime(input);
            return null;
        },
    });
})();
