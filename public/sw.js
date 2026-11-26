/**
 * KontrakanKu - PWA Service Worker (High Reliability & Offline Shell)
 * Zero external dependency.
 */

const CACHE_NAME = 'kontrakanku-pwa-v8';
const STATIC_ASSETS = [
    '/manifest.json',
    '/favicon.svg',
    '/css/aos.css',
    '/js/aos.js',
    '/js/realtime-engine.js?v=8',
    '/icons/icon-192.png',
    '/icons/icon-512.png'
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return cache.addAll(STATIC_ASSETS);
        }).then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => {
            return Promise.all(
                keys.filter((key) => key !== CACHE_NAME).map((key) => {
                    console.log('[SW v8] Purging outdated cache:', key);
                    return caches.delete(key);
                })
            );
        }).then(() => self.clients.claim()).then(() => {
            return self.clients.matchAll({ type: 'window' });
        }).then((clients) => {
            clients.forEach((client) => {
                client.postMessage({ type: 'KONTRAKAN_SW_ACTIVATED', version: CACHE_NAME });
            });
        })
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    const url = new URL(req.url);

    // Skip non-GET requests and external origins
    if (req.method !== 'GET' || url.origin !== self.location.origin) {
        return;
    }

    // Skip API actions, downloads, uploads, and exports from caching
    if (url.pathname.includes('/api/') || 
        url.pathname.includes('/export') || 
        url.pathname.includes('/download') ||
        url.pathname.includes('/uploads/') ||
        url.pathname.includes('/logout')) {
        return;
    }

    // Dynamic Scripts & Stylesheets: Network-First strategy (Always fresh when online, offline fallback)
    if (url.pathname.startsWith('/js/') || url.pathname.startsWith('/css/')) {
        event.respondWith(
            fetch(req).then((res) => {
                if (res.status === 200) {
                    const copy = res.clone();
                    caches.open(CACHE_NAME).then((cache) => cache.put(req, copy));
                }
                return res;
            }).catch(() => caches.match(req))
        );
        return;
    }

    // Static images and icons: Cache-First strategy
    if (url.pathname.startsWith('/icons/') || 
        url.pathname.endsWith('.svg') || 
        url.pathname.endsWith('.png') ||
        url.pathname === '/manifest.json') {
        event.respondWith(
            caches.match(req).then((cached) => {
                return cached || fetch(req).then((res) => {
                    if (res.status === 200) {
                        const copy = res.clone();
                        caches.open(CACHE_NAME).then((cache) => cache.put(req, copy));
                    }
                    return res;
                });
            })
        );
        return;
    }

    // HTML Navigation Pages: Network-Only with offline fallback
    // Never cache dynamic authenticated HTML pages to avoid stale sessions, outdated balances, or expired CSRF tokens!
    if (req.mode === 'navigate' || (req.headers.get('accept') && req.headers.get('accept').includes('text/html'))) {
        event.respondWith(
            fetch(req).catch(() => {
                return new Response(
                    `<!DOCTYPE html>
                    <html lang="id">
                    <head>
                        <meta charset="UTF-8">
                        <meta name="viewport" content="width=device-width, initial-scale=1.0">
                        <title>Offline — KontrakanKu</title>
                        <style>
                            body { font-family: -apple-system, BlinkMacSystemFont, sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; background: #09090b; color: #f4f4f5; text-align: center; padding: 20px; }
                            .card { max-width: 400px; padding: 32px; background: #18181b; border: 1px solid #27272a; border-radius: 16px; }
                            h1 { font-size: 20px; margin-bottom: 8px; }
                            p { font-size: 14px; color: #a1a1aa; line-height: 1.5; }
                            button { margin-top: 20px; padding: 10px 20px; background: #10b981; color: white; border: none; border-radius: 8px; font-weight: bold; cursor: pointer; }
                        </style>
                    </head>
                    <body>
                        <div class="card">
                            <h1>Koneksi Offline</h1>
                            <p>Anda sedang tidak terhubung ke internet. Periksa koneksi data atau Wi-Fi Anda untuk membuka kembali data kontrakan.</p>
                            <button onclick="window.location.reload()">Coba Muat Ulang</button>
                        </div>
                    </body>
                    </html>`,
                    { headers: { 'Content-Type': 'text/html; charset=utf-8' } }
                );
            })
        );
        return;
    }
});
