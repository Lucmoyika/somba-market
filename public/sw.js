const CACHE_NAME = 'somba-static-v1';
const OFFLINE_URL = '/offline.html';

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => cache.add(OFFLINE_URL))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys
                .filter((key) => key.startsWith('somba-static-') && key !== CACHE_NAME)
                .map((key) => caches.delete(key))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    if (request.method !== 'GET' || url.origin !== self.location.origin) return;

    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => caches.match(OFFLINE_URL)),
        );
        return;
    }

    if (!url.pathname.startsWith('/build/') && !url.pathname.startsWith('/icons/')) return;

    event.respondWith(
        caches.open(CACHE_NAME).then(async (cache) => {
            const cached = await cache.match(request);
            try {
                const response = await fetch(request);

                if (response.ok && response.type === 'basic') {
                    cache.put(request, response.clone()).catch((error) => {
                        console.error('Unable to cache a static Somba Market asset.', error);
                    });
                }

                return response;
            } catch (error) {
                if (cached) return cached;

                console.error('Unable to load a static Somba Market asset.', error);
                throw error;
            }
        }),
    );
});
