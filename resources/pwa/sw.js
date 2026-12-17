/* Service worker — Shri Mata Purnagiri Dhaam Yatra 2027
 *  - Pages are always fetched fresh from the network (bookings, payments and admin data are never cached).
 *  - Static files (built CSS/JS/fonts, images, icons) are cached so the app opens fast on slow mobile data.
 *  - If the phone is offline, a friendly offline page is shown instead of the browser error.
 */
const VERSION = '__VERSION__';
const BASE = '__BASE__';          // e.g. "" or "/laravel/purnagiri"
const ASSET = '__ASSET__';        // path prefix of the public folder, e.g. "" or "/laravel/purnagiri/public"
const STATIC = 'yatra-static-' + VERSION;
const OFFLINE_URL = BASE + '/offline';

/* Paths that must never be stored (private or per-user data). */
const NEVER = [/\/admin(\/|$)/, /\/ticket\//, /\/receipt\//, /\/my-booking\//, /\/thank-you\//, /\/booking-status/, /\/documents?\//, /\/export/, /\/download/, /\.pdf$/];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(STATIC)
      .then((c) => c.addAll([OFFLINE_URL, ASSET + '/pwa/icon-192.png']).catch(() => {}))
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => k.startsWith('yatra-') && k !== STATIC).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

const isStaticAsset = (url) =>
  /\/build\/assets\//.test(url.pathname) ||
  /\/(images|pwa|js)\//.test(url.pathname) ||
  /\.(?:png|jpe?g|webp|svg|ico|woff2?)$/.test(url.pathname) ||
  /\/storage\/(?!documents|private)/.test(url.pathname);

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;
  if (NEVER.some((re) => re.test(url.pathname))) return;

  // Page navigations: network only, offline page as fallback.
  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req).catch(() => caches.match(OFFLINE_URL).then((r) => r || new Response('Offline', { status: 503 })))
    );
    return;
  }

  // Static files: cache first (hashed build files never change), refresh in the background for the rest.
  if (isStaticAsset(url)) {
    event.respondWith(
      caches.open(STATIC).then((cache) =>
        cache.match(req).then((hit) => {
          const net = fetch(req).then((res) => {
            if (res && res.status === 200 && res.type === 'basic') cache.put(req, res.clone());
            return res;
          }).catch(() => hit);
          return hit || net;
        })
      )
    );
  }
});

self.addEventListener('message', (e) => { if (e.data === 'skipWaiting') self.skipWaiting(); });
