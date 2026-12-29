/* The service worker of the internal system (US-003): it shows the notices the server sends to this browser («إشعارات المتصفح»).
 * It keeps no page and touches no request. */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (e) => e.waitUntil(self.clients.claim()));

const pages = () => self.clients.matchAll({ type: 'window', includeUncontrolled: true });

self.addEventListener('push', (e) => {
    let n;
    try { n = e.data.json(); } catch { return; }
    e.waitUntil(Promise.all([
        self.registration.showNotification('دانيا بيبرس', {
            body: n.body, dir: 'rtl', lang: 'ar', icon: '/img/app-192.png', tag: 'notice-' + n.id, data: { url: n.url },
        }),
        pages().then((list) => list.forEach((c) => c.postMessage('dania-notice'))),   // the bell counts it at once (NTF-01)
    ]));
});

// a tap opens what the notice is about, in a window of the system that is already open when there is one
self.addEventListener('notificationclick', (e) => {
    e.notification.close();
    const url = new URL(e.notification.data?.url || '/', self.location.origin);
    if (url.origin !== self.location.origin) return;
    e.waitUntil(pages().then(async (list) => {
        const open = list.find((c) => new URL(c.url).pathname === url.pathname) ?? null;
        if (open) return open.focus();   // never leaves a page she may be typing in
        return self.clients.openWindow(url.href);
    }));
});
