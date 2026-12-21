const CACHE_NAME = 'regbio-pointage-v2';
const APP_SHELL = [
  './manifest.webmanifest',
  './images/pwa-192.png',
  './images/pwa-512.png'
];

self.addEventListener('install', event => {
  event.waitUntil(caches.open(CACHE_NAME).then(cache => cache.addAll(APP_SHELL)).catch(() => {}));
  self.skipWaiting();
});

self.addEventListener('activate', event => {
  event.waitUntil(caches.keys().then(keys => Promise.all(keys.filter(key => key !== CACHE_NAME).map(key => caches.delete(key)))));
  self.clients.claim();
});

// Les pages privées de pointage ne sont volontairement jamais mises en cache.
self.addEventListener('fetch', event => {
  const request = event.request;
  if (request.method !== 'GET') return;
  const url = new URL(request.url);
  if (url.origin !== self.location.origin) return;
  if (url.pathname.endsWith('/manifest.webmanifest') || /\/images\/pwa-(192|512)\.png$/.test(url.pathname)) {
    event.respondWith(caches.match(request).then(cached => cached || fetch(request)));
  }
});

self.addEventListener('push', event => {
  let data = {};
  try { data = event.data ? event.data.json() : {}; }
  catch (_) { data = {body: event.data ? event.data.text() : ''}; }

  const title = data.title || 'RegBio – Rappel de pointage';
  const options = {
    body: data.body || 'Pense à enregistrer ton heure de départ.',
    tag: data.tag || 'regbio-pointage',
    renotify: false,
    icon: new URL('images/pwa-192.png', self.registration.scope).href,
    badge: new URL('images/pwa-192.png', self.registration.scope).href,
    data: {url: data.url || new URL('pointage', self.registration.scope).href}
  };
  event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', event => {
  event.notification.close();
  const target = event.notification.data?.url || new URL('pointage', self.registration.scope).href;
  event.waitUntil(clients.matchAll({type: 'window', includeUncontrolled: true}).then(windowClients => {
    for (const client of windowClients) {
      if ('focus' in client && new URL(client.url).origin === self.location.origin) {
        client.navigate(target);
        return client.focus();
      }
    }
    return clients.openWindow(target);
  }));
});
