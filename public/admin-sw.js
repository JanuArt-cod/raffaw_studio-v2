const STATIC_CACHE = 'raffaw-admin-static-v1';

const PRECACHE_ASSETS = [
    '/admin-manifest.webmanifest',
    '/pwa/admin-icon.svg',
    '/pwa/admin-icon-maskable.svg',
];

const IMMUTABLE_ASSET_PATTERN = /^\/build\/assets\/.+\.(js|css|woff2?|ttf|eot|svg|png|jpg|jpeg|webp|ico)$/i;
const PWA_ICON_PATTERN = /^\/pwa\/.+\.(svg|png|ico)$/i;

function isCacheableStaticRequest(request) {
    if (request.method !== 'GET') {
        return false;
    }

    if (request.mode === 'navigate' || request.headers.get('X-Inertia')) {
        return false;
    }

    const acceptHeader = request.headers.get('Accept') || '';
    if (acceptHeader.includes('text/html') || acceptHeader.includes('application/json')) {
        return false;
    }

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) {
        return false;
    }

    return (
        IMMUTABLE_ASSET_PATTERN.test(url.pathname) ||
        PWA_ICON_PATTERN.test(url.pathname) ||
        url.pathname === '/admin-manifest.webmanifest'
    );
}

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches
            .open(STATIC_CACHE)
            .then((cache) => cache.addAll(PRECACHE_ASSETS))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) =>
                Promise.all(
                    keys
                        .filter((key) => key.startsWith('raffaw-admin-') && key !== STATIC_CACHE)
                        .map((key) => caches.delete(key))
                )
            )
            .then(() => self.clients.claim())
    );
});

self.addEventListener('message', (event) => {
    if (event.data && event.data.type === 'CLEAR_ADMIN_CACHE') {
        event.waitUntil(
            caches
                .keys()
                .then((keys) =>
                    Promise.all(
                        keys
                            .filter((key) => key.startsWith('raffaw-admin-'))
                            .map((key) => caches.delete(key))
                    )
                )
        );
    }
});

self.addEventListener('fetch', (event) => {
    if (!isCacheableStaticRequest(event.request)) {
        return;
    }

    event.respondWith(
        caches.match(event.request).then((cachedResponse) => {
            if (cachedResponse) {
                return cachedResponse;
            }

            return fetch(event.request).then((networkResponse) => {
                if (
                    networkResponse &&
                    networkResponse.status === 200 &&
                    networkResponse.type === 'basic'
                ) {
                    const responseClone = networkResponse.clone();
                    caches.open(STATIC_CACHE).then((cache) => {
                        cache.put(event.request, responseClone);
                    });
                }

                return networkResponse;
            });
        })
    );
});