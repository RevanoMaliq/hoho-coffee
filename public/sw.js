/*
 * Pekerja latar aplikasi HOHO Coffee.
 * Berkas berhash disimpan selamanya, halaman selalu diambil dari server dan memakai salinan hanya saat luring.
 * Gambar menu memakai salinannya dulu, lalu diperbarui di latar. Data API dan panel tidak pernah disimpan.
 */
const CACHE = 'hoho-2';
const SHELL = '/menu';

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE).then((cache) => cache.add(new Request(SHELL, { cache: 'reload' }))).catch(() => undefined).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((key) => key !== CACHE).map((key) => caches.delete(key)))).then(() => self.clients.claim()));
});

self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);
    if (request.method !== 'GET' || url.origin !== location.origin || url.pathname.startsWith('/api/') || url.pathname.startsWith('/kelola')) return;

    if (/^\/(build|ikon)\//.test(url.pathname)) {
        event.respondWith(caches.match(request).then((hit) => hit || fetch(request).then((response) => {
            if (response.ok) {
                const copy = response.clone();
                caches.open(CACHE).then((cache) => cache.put(request, copy));
            }

            return response;
        })));
    } else if (url.pathname.startsWith('/gambar/3d/')) {
        event.respondWith(caches.open(CACHE).then((cache) => cache.match(request).then((hit) => {
            const fresh = fetch(request).then((response) => {
                if (response.ok) cache.put(request, response.clone());

                return response;
            });
            if (hit) fresh.catch(() => undefined);

            return hit || fresh;
        })));
    } else if (request.mode === 'navigate') {
        event.respondWith(fetch(request).then((response) => {
            // Satu salinan cukup: semua halaman memakai kerangka yang sama.
            if (response.ok && url.pathname === SHELL) {
                const copy = response.clone();
                caches.open(CACHE).then((cache) => cache.put(SHELL, copy));
            }

            return response;
        }).catch(() => caches.match(SHELL).then((hit) => hit || Response.error())));
    }
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const to = event.notification.data?.url ?? '/pesanan';
    event.waitUntil(self.clients.matchAll({ type: 'window' }).then((open) => (open[0] ? open[0].focus().then((c) => c.navigate(to)) : self.clients.openWindow(to))));
});
