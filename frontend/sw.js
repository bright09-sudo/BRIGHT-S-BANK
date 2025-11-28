// Basic SW: caches app shell for offline-first demo
const CACHE = 'bright-bank-v1';
const ASSETS = [
  '/',
  '/frontend/index.html',
  // add more static assets if present (CSS, JS)
];

self.addEventListener('install', e => {
  e.waitUntil(caches.open(CACHE).then(c => c.addAll(ASSETS)));
  self.skipWaiting();
});

self.addEventListener('fetch', e => {
  e.respondWith(caches.match(e.request).then(r => r || fetch(e.request)));
});