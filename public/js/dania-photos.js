/* Dania Baibars System: photo upload field (EN-01c, FSD CMP-06 and §7.2).
 * «الكاميرا» or «المعرض» → check type (E-010), size (E-011) and count (E-012) → compress JPG, PNG and WEBP
 * on the device to 1600 px on the longest side → upload one at a time with a progress bar → the server
 * checks again (App\Livewire\Concerns\WithPhotos::addPhoto). An upload cut by a lost connection starts
 * again when the connection is back; any other failure shows E-013.
 * A tap on a thumbnail opens it large («معاينة الصورة»); «×» deletes it after C-003.
 * Behaviour follows the prototype (UI.photos). Loaded after dania.js.
 */
(function () {
    'use strict';

    const D = window.Dania;
    const MAX_BYTES = 10 * 1024 * 1024;
    const LONG_SIDE = 1600;
    const TYPE_OK = (f) => /\.(jpe?g|png|heic|heif|webp)$/i.test(f.name) || /^image\/(jpeg|png|heic|heif|webp)$/.test(f.type);
    const SHRINKS = (f) => /^image\/(jpeg|png|webp)$/.test(f.type);

    const wireOf = (box) => {
        const root = box.closest('[wire\\:id]');
        return root && window.Livewire ? window.Livewire.find(root.getAttribute('wire:id')) : null;
    };

    /* JPG, PNG and WEBP shrink to 1600 px as JPEG; anything the browser cannot draw (HEIC) goes as it is */
    const compress = (file) => new Promise((resolve) => {
        if (!SHRINKS(file)) return resolve(file);
        const img = new Image();
        const url = URL.createObjectURL(file);
        img.onload = () => {
            const k = Math.min(1, LONG_SIDE / Math.max(img.width, img.height));
            const c = document.createElement('canvas');
            c.width = Math.round(img.width * k);
            c.height = Math.round(img.height * k);
            c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
            URL.revokeObjectURL(url);
            c.toBlob((blob) => {
                if (!blob) return resolve(file);
                resolve(new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' }));
            }, 'image/jpeg', 0.82);
        };
        img.onerror = () => { URL.revokeObjectURL(url); resolve(file); };
        img.src = url;
    });

    const waitOnline = () => new Promise((resolve) => {
        if (navigator.onLine && !document.querySelector('#netbar:not([hidden])')) return resolve();
        const back = () => { window.removeEventListener('online', back); resolve(); };
        window.addEventListener('online', back);
    });

    /* a thumbnail shown while the photo uploads */
    const pendingThumb = (box, file) => {
        const t = document.createElement('div');
        t.className = 't';
        t.setAttribute('data-uploading', '');
        if (SHRINKS(file)) {
            const img = document.createElement('img');
            img.alt = '';
            img.src = URL.createObjectURL(file);
            t.appendChild(img);
        } else {
            const n = document.createElement('div');
            n.className = 'noprev';
            n.textContent = (file.name.split('.').pop() || '').toUpperCase();
            t.appendChild(n);
        }
        const pr = document.createElement('div');
        pr.className = 'pr';
        pr.innerHTML = '<i></i>';
        t.appendChild(pr);
        box.querySelector('.ph-pending').appendChild(t);
        return t;
    };

    const uploadOne = (wire, file, bar) => new Promise((resolve, reject) => {
        wire.upload('photoUpload', file,
            () => resolve(),
            () => reject(new Error('upload')),
            (e) => { bar.style.width = (e.detail.progress || 0) + '%'; });
    });

    const queues = new WeakMap();

    const add = (box, files) => {
        const wire = wireOf(box);
        if (!wire) return;
        const field = box.dataset.photos;
        const max = +box.dataset.max || 10;

        let chain = queues.get(box) || Promise.resolve();
        files.forEach((file) => {
            chain = chain.then(async () => {
                const count = (+box.dataset.taken || 0) + box.querySelectorAll('[data-photo], [data-uploading]').length;
                if (count >= max) { D.toast(D.msg('E-012', { 'الحد': max }), 'e'); return; }
                if (!TYPE_OK(file)) { D.toast(D.msg('E-010'), 'e'); return; }
                if (file.size > MAX_BYTES) { D.toast(D.msg('E-011'), 'e'); return; }

                const small = await compress(file);
                const thumb = pendingThumb(box, small);
                const bar = thumb.querySelector('.pr i');
                try {
                    for (;;) {
                        await waitOnline(); // the upload resumes when the connection is back (§7.2)
                        try { await uploadOne(wire, small, bar); break; } catch (e) {
                            if (navigator.onLine && !document.querySelector('#netbar:not([hidden])')) throw e;
                        }
                    }
                    await wire.call('addPhoto', field, max);
                } catch (e) {
                    D.toast(D.msg('E-013'), 'e');
                } finally {
                    thumb.remove();
                }
            });
        });
        queues.set(box, chain);
    };

    document.addEventListener('change', (e) => {
        const input = e.target;
        if (!input.matches || !input.matches('[data-photo-input]')) return;
        const box = input.closest('[data-photos]');
        if (box && input.files.length) add(box, [...input.files]);
        input.value = '';
    });

    /* «معاينة الصورة»: the photo large in a window */
    const zoom = (src) => {
        const before = document.activeElement;
        const ov = document.createElement('div');
        ov.className = 'ov';
        ov.setAttribute('data-zoom-window', '');
        ov.innerHTML = '<div class="mdl zoom" role="dialog" aria-modal="true" aria-labelledby="zoom-title">'
            + '<div class="mdl-h"><h2 id="zoom-title">معاينة الصورة</h2><button type="button" class="ib" data-x aria-label="إغلاق">×</button></div>'
            + '<div class="mdl-b"><img alt=""></div></div>';
        ov.querySelector('img').src = src;
        const shut = () => { ov.remove(); document.removeEventListener('keydown', onKey, true); before && before.focus && before.focus(); };
        const onKey = (e) => { if (e.key === 'Escape') { e.preventDefault(); shut(); } };
        ov.addEventListener('click', (e) => { if (e.target === ov || e.target.closest('[data-x]')) shut(); });
        document.addEventListener('keydown', onKey, true);
        document.body.appendChild(ov);
        ov.querySelector('[data-x]').focus();
    };

    document.addEventListener('click', (e) => {
        const box = e.target.closest('[data-photos]');
        if (!box) return;
        const z = e.target.closest('[data-zoom]');
        if (z) { zoom(z.src); return; }
        const del = e.target.closest('[data-del]');
        if (del) {
            const wire = wireOf(box);
            D.confirm({
                code: 'C-003', title: 'حذف صورة', danger: true,
                then: () => wire && wire.call('removePhoto', box.dataset.photos, +del.dataset.del),
            });
        }
    });

    Object.assign(window.Dania, { zoomPhoto: zoom, compressPhoto: compress });
})();
