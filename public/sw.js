const STATIC_CACHE = 'hm-static-v10';
const BIBLE_CACHE  = 'hm-bible-v1';

const PRECACHE_URLS = [
    '/assets/css/bootstrap.min.css',
    '/assets/css/bootstrap-icons.min.css',
    '/assets/js/bootstrap.bundle.min.js',
    '/assets/img/pwa-icon.svg',
    '/hymnal-32.png',
    '/bible-32.png',
    '/assets/fonts/montserrat-400.woff2',
    '/assets/fonts/montserrat-700.woff2',
    '/assets/fonts/plus-jakarta-sans-400.woff2',
    '/assets/fonts/plus-jakarta-sans-700.woff2',
    '/assets/fonts/lato-400.woff2',
    '/assets/fonts/lato-700.woff2',
    '/assets/fonts/lora-400.woff2',
    '/assets/fonts/lora-700.woff2',
    '/assets/fonts/outfit-400.woff2',
    '/assets/fonts/outfit-700.woff2',
    '/assets/fonts/dancing-script-400.woff2',
    '/assets/fonts/dancing-script-700.woff2',
    '/assets/fonts/changa-one-400.woff2',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(STATIC_CACHE)
            .then((cache) => cache.addAll(PRECACHE_URLS).catch(() => {}))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    const allowed = new Set([STATIC_CACHE, BIBLE_CACHE]);
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys.filter((k) => !allowed.has(k)).map((k) => caches.delete(k))
            ))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;

    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;

    // 1. Assets estáticos (CSS, JS, fuentes, íconos): Cache-First con actualización en segundo plano
    if (
        url.pathname.startsWith('/assets/css/') ||
        url.pathname.startsWith('/assets/js/') ||
        url.pathname.startsWith('/assets/fonts/') ||
        url.pathname.startsWith('/assets/img/icon-') ||
        url.pathname === '/assets/img/pwa-icon.svg' ||
        url.pathname === '/hymnal-32.png' ||
        url.pathname === '/bible-32.png'
    ) {
        event.respondWith(
            caches.open(STATIC_CACHE).then(async (cache) => {
                const cached = await cache.match(req);
                const networkPromise = fetch(req).then((res) => {
                    if (res && res.ok) {
                        cache.put(req, res.clone());
                    }
                    return res;
                }).catch(() => null);
                return cached || networkPromise || fetch(req);
            })
        );
        return;
    }

    // 2. Capítulos y libros de Biblia (solo lectura): Network-First con respaldo offline
    if (/\/biblia\/api\/[^/]+\/(books|chapter\/\d+\/\d+)$/i.test(url.pathname)) {
        event.respondWith(
            caches.open(BIBLE_CACHE).then(async (cache) => {
                try {
                    const res = await fetch(req);
                    const cc  = (res.headers.get('Cache-Control') || '').toLowerCase();
                    if (res && res.ok && !cc.includes('no-store')) {
                        cache.put(req, res.clone());
                    }
                    return res;
                } catch {
                    const cached = await cache.match(req);
                    if (cached) return cached;
                    return new Response(JSON.stringify({ error: 'Sin conexión y el capítulo no está guardado en caché.' }), {
                        status: 503,
                        headers: { 'Content-Type': 'application/json; charset=utf-8' },
                    });
                }
            })
        );
    }
});
