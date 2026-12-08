const CACHE_NAME = 'acadserv2027-v9';
const APP_SHELL = [
  './',
  './index.html',
  './register.html',
  './farmer.html',
  './bionplus.html',
  './field-ops.html',
  './rcbd.html',
  './training.html',
  './manual.html',
  './impact.html',
  './social.html',
  './admin.html',
  './css/style.css?v=2',
  './js/ui-shell.js',
  './js/api.js',
  './js/public.js',
  './js/register.js',
  './js/farmer.js',
  './js/bionplus.js',
  './js/field-ops.js',
  './js/rcbd.js',
  './js/training.js',
  './js/impact.js',
  './js/social.js',
  './js/admin.js',
  './assets/images/hero_bionplus_3d.jpg?v=2',
  './manifest.json'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => cache.addAll(APP_SHELL)).catch(() => {})
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k)))
    )
  );
  self.clients.claim();
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;

  // Network-first for API endpoints
  if (req.url.includes('/api/')) {
    event.respondWith(
      fetch(req).catch(() => caches.match(req))
    );
    return;
  }

  // Cache-first with network fallback for static app shell
  event.respondWith(
    caches.match(req).then((cached) => {
      const fetchPromise = fetch(req)
        .then((res) => {
          if (res && res.status === 200) {
            const clone = res.clone();
            caches.open(CACHE_NAME).then((cache) => cache.put(req, clone));
          }
          return res;
        })
        .catch(() => cached);
      return cached || fetchPromise;
    })
  );
});
