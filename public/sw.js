/* The service worker of the internal system (US-003): a browser needs one to register for notifications.
 * It keeps no page and touches no request. Showing a notice («push») comes with the driver that really sends it. */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (e) => e.waitUntil(self.clients.claim()));
