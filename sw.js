// sw.js - Service Worker VibeStream
// Wajib ada supaya browser menganggap aplikasi ini "installable" (PWA) dan memunculkan opsi Install/Download.

const CACHE_NAME = 'vibestream-shell-v1';
const STATIC_ASSETS = [
    'assets/favicon.svg',
    'assets/favicon-192.png',
    'assets/favicon-512.png',
    'assets/logo-512.png',
    'assets/site.webmanifest'
];

// --- INSTALL: simpan aset statis (logo/ikon) ke cache supaya tetap muncul walau koneksi lemot ---
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => cache.addAll(STATIC_ASSETS))
            .catch(() => {}) // jangan gagalkan instalasi kalau salah satu aset gagal di-cache
    );
    self.skipWaiting();
});

// --- ACTIVATE: bersihkan cache versi lama ---
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k)))
        )
    );
    self.clients.claim();
});

// --- FETCH: aset statis pakai cache-first (cepat), tapi halaman & data musik/lirik SELALU
//     diambil terbaru dari jaringan supaya tidak pernah menampilkan lagu/lirik yang basi ---
self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;

    const isStaticAsset = STATIC_ASSETS.some((asset) => req.url.includes(asset));

    if (isStaticAsset) {
        event.respondWith(
            caches.match(req).then((cached) => cached || fetch(req))
        );
        return;
    }

    event.respondWith(
        fetch(req).catch(() => caches.match(req))
    );
});
