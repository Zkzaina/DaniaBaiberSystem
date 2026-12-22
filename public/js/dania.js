/* Dania Baibars System: shared interface behaviour (EN-01a).
 * CMP-14 toasts and field errors, CMP-05 confirm window, CMP-04 no-connection bar,
 * and the C-001 guard for forms with unsaved changes.
 * Message texts come from lang/ar/messages.php through window.DaniaMsg (set in the layout).
 * Behaviour follows the prototype («04e Prototype - Dania Baibars System.html», UI.toast / UI.ask / applyOffline).
 */
(function () {
    'use strict';

    const MSG = window.DaniaMsg || { texts: {}, buttons: {} };

    const msg = (code, vars) => {
        let t = MSG.texts[code] ?? code;
        Object.entries(vars || {}).forEach(([k, v]) => { t = t.split('{' + k + '}').join(String(v)); });
        return t;
    };

    const el = (tag, attrs, children) => {
        const n = document.createElement(tag);
        Object.entries(attrs || {}).forEach(([k, v]) => {
            if (v === false || v == null) return;
            if (k === 'text') n.textContent = v;
            else if (k === 'class') n.className = v;
            else n.setAttribute(k, v === true ? '' : v);
        });
        (children || []).forEach(c => c && n.appendChild(c));
        return n;
    };

    /* ---------- CMP-14 toasts: top of the screen, gone after 4 seconds ---------- */
    const TOAST_MS = 4000;

    const toast = (text, kind = 's', persist = false) => {
        let box = document.querySelector('.toasts');
        if (!box) {
            box = el('div', { class: 'toasts', role: 'status', 'aria-live': 'polite' });
            document.body.appendChild(box);
        }
        const t = el('div', { class: 'toast ' + kind, 'data-toast': kind }, [el('span', { text })]);
        if (persist || kind === 'e') {
            const x = el('button', { type: 'button', 'aria-label': 'إغلاق', text: '×' });
            x.addEventListener('click', () => t.remove());
            t.appendChild(x);
        }
        box.appendChild(t);
        // a system error stays until it is closed with «×»
        if (!(persist && kind === 'e')) setTimeout(() => t.remove(), TOAST_MS);
        return t;
    };

    /* ---------- CMP-14 field errors: go to the first red field and show E-021 ---------- */
    const firstBad = (root) => {
        const bad = (root || document).querySelector('.f.bad .in, .f.bad input, .f.bad select, .f.bad textarea');
        if (!bad) return false;
        bad.focus();
        bad.scrollIntoView({ block: 'center', behavior: 'smooth' });
        toast(msg('E-021'), 'e');
        return true;
    };

    /* ---------- CMP-05 confirm window ---------- */
    const confirmBox = (o) => {
        const [okLabel, cancelLabel] = MSG.buttons[o.code] || ['تأكيد', 'تراجع'];
        const before = document.activeElement;
        const title = el('h2', { id: 'cf-title', text: o.title || 'تأكيد' });
        const close = el('button', { type: 'button', class: 'ib', 'data-x': true, 'aria-label': 'إغلاق', text: '×' });
        const text = el('p', { id: 'cf-text', text: o.text || msg(o.code, o.vars) });
        const body = el('div', { class: 'mdl-b' }, [text]);

        let reason = null;
        if (o.reason) {
            reason = el('textarea', { id: 'cf-reason', class: 'in', rows: 3, maxlength: 255 });
            body.appendChild(el('div', { class: 'f', style: 'margin-top:12px' }, [
                el('label', { for: 'cf-reason', class: 'req', text: 'السبب' }), reason,
            ]));
        }

        const ok = el('button', { type: 'button', class: 'btn' + (o.danger ? ' d' : ''), 'data-ok': true, disabled: !!o.reason, text: o.ok || okLabel });
        const cancel = el('button', { type: 'button', class: 'btn o', 'data-cancel': true, text: o.cancel || cancelLabel });
        const dialog = el('div', { class: 'mdl', role: 'alertdialog', 'aria-modal': 'true', 'aria-labelledby': 'cf-title', 'aria-describedby': 'cf-text' }, [
            el('div', { class: 'mdl-h' }, [title, close]), body, el('div', { class: 'mdl-f' }, [ok, cancel]),
        ]);
        const ov = el('div', { class: 'ov cf', 'data-confirm': o.code || true }, [dialog]);

        let busy = false;
        const shut = () => {
            ov.remove();
            document.removeEventListener('keydown', onKey, true);
            if (before && before.focus) before.focus();
        };
        const dismiss = () => { if (!busy) { shut(); o.onCancel && o.onCancel(); } };
        const onKey = (e) => {
            if (e.key === 'Escape') { e.preventDefault(); dismiss(); }
            if (e.key === 'Tab') { // keep the focus inside the window
                const f = [...dialog.querySelectorAll('button:not([disabled]),textarea')];
                const i = f.indexOf(document.activeElement);
                if (e.shiftKey && i <= 0) { e.preventDefault(); f[f.length - 1].focus(); }
                else if (!e.shiftKey && i === f.length - 1) { e.preventDefault(); f[0].focus(); }
            }
        };

        reason && reason.addEventListener('input', () => { ok.disabled = !reason.value.trim(); });
        cancel.addEventListener('click', dismiss);
        close.addEventListener('click', dismiss);
        ov.addEventListener('click', (e) => { if (e.target === ov) dismiss(); });
        ok.addEventListener('click', async () => {
            if (busy) return; // no double click
            busy = true;
            ok.classList.add('is-busy');
            ok.setAttribute('aria-busy', 'true');
            ok.replaceChildren(el('span', { class: 'spin', 'aria-hidden': 'true' }));
            try {
                await (o.then ? o.then(reason ? reason.value.trim() : undefined) : null);
            } finally {
                busy = false;
                shut();
            }
        });

        document.addEventListener('keydown', onKey, true);
        document.body.appendChild(ov);
        (reason || cancel).focus();
        return ov;
    };

    /* ---------- CMP-04 no connection: W-901 bar, saving disabled, S-901 when back ---------- */
    let offline = !navigator.onLine;

    const applyOffline = () => {
        const bar = document.getElementById('netbar');
        if (bar) bar.hidden = !offline;
        document.querySelectorAll('[data-save]').forEach(b => {
            if (offline) {
                if (b.dataset.wasDisabled === undefined) b.dataset.wasDisabled = b.disabled ? '1' : '';
                b.disabled = true;
            } else if (b.dataset.wasDisabled !== undefined) {
                b.disabled = b.dataset.wasDisabled === '1';
                delete b.dataset.wasDisabled;
            }
        });
    };

    const setOffline = (on) => {
        const was = offline;
        offline = on;
        applyOffline();
        if (was && !on) toast(msg('S-901'), 's');
    };

    window.addEventListener('offline', () => setOffline(true));
    window.addEventListener('online', () => setOffline(false));
    // keep new save buttons (after a Livewire update) disabled while offline
    new MutationObserver(() => { if (offline) applyOffline(); }).observe(document.documentElement, { childList: true, subtree: true });

    /* ---------- C-001: leaving a form with unsaved changes ---------- */
    const guarded = () => [...document.querySelectorAll('[data-dirty-guard]')];
    const isDirty = () => guarded().some(f => f.dataset.dirty === '1');
    const markClean = () => guarded().forEach(f => { delete f.dataset.dirty; });

    document.addEventListener('input', (e) => {
        const f = e.target.closest && e.target.closest('[data-dirty-guard]');
        if (f) f.dataset.dirty = '1';
    }, true);
    document.addEventListener('submit', (e) => {
        if (e.target.matches('[data-dirty-guard]') && !e.defaultPrevented) delete e.target.dataset.dirty;
    });

    /* CMP-01 «→»: the previous screen of the system, or the role's home page when there is none (§4.2) */
    const goBack = (t) => {
        let prev = null;
        try { prev = document.referrer ? new URL(document.referrer) : null; } catch (e) {}
        if (prev && prev.origin === location.origin && prev.pathname !== '/login' && history.length > 1) history.back();
        else location.href = t.dataset.home || '/';
    };

    document.addEventListener('click', (e) => {
        if (!isDirty() || e.defaultPrevented) return;
        const t = e.target.closest('a[href], [data-back]');
        if (!t) return;
        const href = t.getAttribute('href') || '';
        // in-page links, new tabs and «اتصال» (tel:) do not leave the form
        if (t.closest('[data-dirty-guard], .ov') || t.target === '_blank' || href.startsWith('#') || href.startsWith('tel:')) return;
        e.preventDefault();
        e.stopImmediatePropagation();
        confirmBox({
            code: 'C-001', title: 'تغييرات غير محفوظة',
            then: () => {
                markClean();
                if (t.hasAttribute('data-back')) goBack(t);
                else location.href = t.href;
            },
        });
    }, true);

    document.addEventListener('click', (e) => {
        const t = e.target.closest('[data-back]');
        if (!t || e.defaultPrevented) return;
        e.preventDefault();
        goBack(t);
    });

    /* CMP-01: Ctrl+K opens the search (GEN-01), for the roles that have it */
    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            const s = document.querySelector('[data-search]');
            if (s) { e.preventDefault(); s.click(); }
        }
    });

    window.addEventListener('beforeunload', (e) => {
        if (isDirty()) { e.preventDefault(); e.returnValue = ''; }
    });

    /* ---------- events from Livewire components (App\Livewire\Concerns\WithFormFeedback) ---------- */
    const later = (fn) => requestAnimationFrame(() => requestAnimationFrame(fn)); // after Livewire has redrawn the page
    window.addEventListener('dania-toast', (e) => toast(e.detail.text, e.detail.kind, e.detail.persist));
    window.addEventListener('dania-invalid', () => later(() => firstBad()));
    window.addEventListener('dania-saved', markClean);

    /* ---------- a Livewire request the server refused or could not finish ---------- */
    document.addEventListener('livewire:init', () => {
        window.Livewire.hook('request', ({ fail }) => {
            fail(({ status, preventDefault }) => {
                if (status === 419) { preventDefault(); toast(msg('E-902'), 'e', true); }
                else if (status === 403) { preventDefault(); toast(msg('E-906'), 'e'); }
                else if (status >= 500) { preventDefault(); toast(msg('E-900'), 'e', true); }
            });
        });
    });

    /* ---------- messages flashed by the server on a full page load ---------- */
    document.addEventListener('DOMContentLoaded', () => {
        applyOffline();
        (window.DaniaFlash || []).forEach(f => toast(f.text, f.kind, f.persist));
    });

    window.Dania = { msg, toast, confirm: confirmBox, firstBad, isDirty, markClean, setOffline };
})();
