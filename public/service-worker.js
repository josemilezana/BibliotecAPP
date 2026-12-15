/* BibliotecAPP v1.0.0 — caché EXCLUSIVA de recursos estáticos públicos. */
'use strict';
const CACHE_PREFIX = 'bibliotecapp-public-assets-';
const CACHE_NAME = CACHE_PREFIX + '1.0.0';
const ASSETS = [
  './assets/app.js?v=1.0.0',
  './assets/style.css?v=1.0.0',
  './assets/bibliotecapp_logo.png',
  './assets/bibliotecapp_icon.png',
  './assets/apple_touch_icon.png',
  './assets/pwa-icon-192.png',
  './assets/pwa-icon-512.png',
  './assets/pwa-maskable-192.png',
  './assets/pwa-maskable-512.png'
];
const PUBLIC_PATHS = new Set(ASSETS.map(path => new URL(path, self.registration.scope).pathname));
self.addEventListener('install', event => {
  event.waitUntil((async () => {
    const cache = await caches.open(CACHE_NAME);
    // Un recurso ausente no debe impedir instalar la PWA.
    await Promise.allSettled(ASSETS.map(path => cache.add(new Request(path, {cache: 'reload', credentials: 'omit'}))));
    await self.skipWaiting();
  })());
});
self.addEventListener('activate', event => {
  event.waitUntil((async () => {
    const names = await caches.keys();
    await Promise.all(names.filter(name => name.startsWith(CACHE_PREFIX) && name !== CACHE_NAME)
      .map(name => caches.delete(name)));
    await self.clients.claim();
  })());
});
self.addEventListener('fetch', event => {
  const req = event.request;
  if (req.method !== 'GET' || !['script','style','image'].includes(req.destination)) return;
  const url = new URL(req.url);
  if (url.origin !== self.location.origin || !PUBLIC_PATHS.has(url.pathname)) return;
  // Excluye index.php, api.php, imágenes de avatar, solicitudes, mensajes,
  // formularios, documentos con CSRF y respuestas de usuario.
  event.respondWith((async () => {
    const cache = await caches.open(CACHE_NAME);
    try {
      const response = await fetch(req);
      if (response.ok && response.type === 'basic') {
        try { await cache.put(req, response.clone()); } catch (_) { /* cuota privada */ }
      }
      return response;
    } catch (err) {
      const cached = await cache.match(req);
      if (cached) return cached;
      throw err;
    }
  })());
});
