// Caches only static build files (hashed names, so never stale). Pages and data
// always come from the server: there is no offline data entry.
const CACHE = 'static-v2';

self.addEventListener('install', () => self.skipWaiting());

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const url = new URL(event.request.url);

    if (event.request.method !== 'GET' || url.origin !== location.origin
        || !(url.pathname.startsWith('/build/') || url.pathname.startsWith('/icons/'))) {
        return;
    }

    event.respondWith(
        caches.match(event.request).then((hit) => hit || fetch(event.request).then((response) => {
            if (response.ok) {
                const copy = response.clone();
                caches.open(CACHE).then((cache) => cache.put(event.request, copy));
            }
            return response;
        })),
    );
});
