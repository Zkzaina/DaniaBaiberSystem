/* AUTH-04 «حسابي» (US-003): «إشعارات المتصفح» and «تثبيت التطبيق على الهاتف».
 * The switch asks the browser, then registers this device with the server; a refusal shows E-960 and registers nothing.
 * The install button opens the browser's own window when it offers one, otherwise the guide (A-05).
 */
(function () {
    'use strict';

    // Chrome offers the install window once, soon after the page opens: kept until the button is tapped
    let offer = null;
    window.addEventListener('beforeinstallprompt', (e) => { e.preventDefault(); offer = e; });

    const bytes = (key) => {
        const raw = atob(key.replace(/-/g, '+').replace(/_/g, '/').padEnd(Math.ceil(key.length / 4) * 4, '='));
        return Uint8Array.from(raw, (c) => c.charCodeAt(0));
    };

    window.daniaAccount = (key, registered) => ({
        canPush: !!key && 'Notification' in window && 'serviceWorker' in navigator && 'PushManager' in window,
        on: false,
        busy: false,
        guide: false,
        installed: window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true,

        init() {
            // the permission may have been taken back in the browser's settings since
            this.on = registered && this.canPush && Notification.permission === 'granted';
            window.addEventListener('appinstalled', () => { this.installed = true; this.guide = false; });
        },

        async toggle(box) {
            const want = box.checked;
            this.busy = true;
            try {
                if (want) await this.switchOn(); else await this.switchOff();
            } catch (e) {
                console.warn('dania: browser notifications', e);
                window.Dania.toast(window.Dania.msg('E-900'), 'e');
            } finally {
                this.busy = false;
                box.checked = this.on;
            }
        },

        async switchOn() {
            if (await Notification.requestPermission() !== 'granted') {
                window.Dania.toast(window.Dania.msg('E-960'), 'e');
                return;
            }
            await navigator.serviceWorker.register('/sw.js');
            const worker = await navigator.serviceWorker.ready;
            const sub = await worker.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: bytes(key) });
            this.on = await this.$wire.pushOn(sub.toJSON());
        },

        async switchOff() {
            await this.$wire.pushOff();
            this.on = false;
            const worker = await navigator.serviceWorker.getRegistration('/');
            const sub = worker && await worker.pushManager.getSubscription();
            if (sub) await sub.unsubscribe();
        },

        async install() {
            if (!offer) { this.guide = true; return; }
            const o = offer;
            offer = null;   // a browser lets each offer be used once
            await o.prompt();
        },
    });
})();
