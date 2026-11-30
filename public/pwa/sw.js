/* SchoolAbsen Scanner Service Worker - Scope: /scan/ */
const CACHE_NAME = 'school-absen-scan-v2';
const PRECACHE_ASSETS = [
    '/scan/',
    '/scan/manifest.json',
    '/favicon.ico',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return cache.addAll(PRECACHE_ASSETS);
        }).then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => {
            return Promise.all(
                keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key))
            );
        }).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const url = new URL(event.request.url);

    // Only handle requests inside /scan scope or same-origin assets
    if (!url.pathname.startsWith('/scan') && !url.pathname.startsWith('/build/')) {
        return;
    }

    // Skip non-GET requests (API ingests handled by IndexedDB sync queue)
    if (event.request.method !== 'GET') {
        return;
    }

    // Network-first for HTML navigation so updated Vite asset hashes load immediately when online
    if (event.request.mode === 'navigate') {
        event.respondWith(
            fetch(event.request)
                .then((networkResponse) => {
                    if (networkResponse && networkResponse.status === 200) {
                        const responseClone = networkResponse.clone();
                        caches.open(CACHE_NAME).then((cache) => {
                            cache.put(event.request, responseClone);
                        });
                    }
                    return networkResponse;
                })
                .catch(() => caches.match(event.request).then((res) => res || caches.match('/scan/')))
        );
        return;
    }

    event.respondWith(
        caches.match(event.request).then((cachedResponse) => {
            const fetchPromise = fetch(event.request).then((networkResponse) => {
                if (networkResponse && networkResponse.status === 200) {
                    const responseClone = networkResponse.clone();
                    caches.open(CACHE_NAME).then((cache) => {
                        cache.put(event.request, responseClone);
                    });
                }
                return networkResponse;
            }).catch(() => {
                // If offline and request is HTML navigation, return cached /scan/
                if (event.request.mode === 'navigate') {
                    return caches.match('/scan/');
                }
                return cachedResponse;
            });

            return cachedResponse || fetchPromise;
        })
    );
});

// Background Sync Prototype (P0-SPK-14)
self.addEventListener('sync', (event) => {
    if (event.tag === 'attendance-sync') {
        event.waitUntil(
            self.clients.matchAll().then((clients) => {
                clients.forEach((client) => {
                    client.postMessage({ type: 'BACKGROUND_SYNC_TRIGGER' });
                });
            })
        );
    }
});

// Web Push (FCM / Web Push) prototype (P0-SPK-22)
self.addEventListener('push', (event) => {
    let payload = { title: 'SchoolAbsen Scanner', body: 'New notification', data: {} };
    if (event.data) {
        try {
            payload = event.data.json();
        } catch {
            payload.body = event.data.text();
        }
    }

    // Silent sync notification handling
    if (payload.data && payload.data.type === 'SILENT_SYNC') {
        event.waitUntil(
            self.clients.matchAll().then((clients) => {
                clients.forEach((client) => {
                    client.postMessage({ type: 'SILENT_SYNC_TRIGGER', payload });
                });
            })
        );
        return;
    }

    const title = payload.title || payload.notification?.title || 'SchoolAbsen Alert';
    const options = {
        body: payload.body || payload.notification?.body || 'RFID Scanner Alert',
        icon: '/favicon.ico',
        badge: '/favicon.ico',
        data: payload.data || {},
    };

    event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clients) => {
            for (const client of clients) {
                if (client.url.includes('/scan') && 'focus' in client) {
                    return client.focus();
                }
            }
            if (self.clients.openWindow) {
                return self.clients.openWindow('/scan/');
            }
        })
    );
});
