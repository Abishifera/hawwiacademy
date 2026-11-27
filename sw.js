const CACHE_NAME = 'elms-appshell-v2';
const APP_SHELL = [
  './',
  './index.php',
  './assets/css/login.css',
  './assets/css/ems-login.css',
  './assets/img/pwa-192.png',
  './assets/img/pwa-512.png'
];

self.addEventListener('install', function(event) {
  event.waitUntil(
    caches.open(CACHE_NAME).then(function(cache) {
      return cache.addAll(APP_SHELL).catch(function() {});
    }).then(function() {
      return self.skipWaiting();
    })
  );
});

self.addEventListener('activate', function(event) {
  event.waitUntil(
    caches.keys().then(function(names) {
      return Promise.all(names.map(function(name) {
        if (name !== CACHE_NAME) { return caches.delete(name); }
      }));
    }).then(function() {
      return self.clients.claim();
    })
  );
});

self.addEventListener('fetch', function(event) {
  if (event.request.method !== 'GET') { return; }
  const url = new URL(event.request.url);
  if (url.origin !== location.origin) { return; }

  // Page navigations: network-first so stale/error pages are never served from cache
  if (event.request.mode === 'navigate') {
    event.respondWith(
      fetch(event.request).then(function(response) {
        return response;
      }).catch(function() {
        return caches.match('./index.php');
      })
    );
    return;
  }

  // Static assets only: cache-first with network fallback
  event.respondWith(
    caches.match(event.request).then(function(cached) {
      if (cached) { return cached; }
      return fetch(event.request).then(function(response) {
        if (response && response.status === 200 && response.type === 'basic') {
          const clone = response.clone();
          caches.open(CACHE_NAME).then(function(cache) {
            cache.put(event.request, clone);
          });
        }
        return response;
      }).catch(function() {});
    })
  );
});
