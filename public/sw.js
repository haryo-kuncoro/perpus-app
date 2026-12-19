/* Service worker PustakaPantau. Hanya menyimpan berkas statis (CSS/JS/ikon) dan halaman offline.
   Halaman aplikasi, data, dan semua POST SELALU diambil dari server, tidak pernah disimpan. */
const VERSION = 'pustakapantau-v1.8.0';
const STATIC = VERSION + '-static';
const SCOPE = self.registration.scope; // diakhiri "/", ikut subfolder instalasi
const OFFLINE = new URL('offline.html', SCOPE).href;
const ASSETS = new URL('assets/', SCOPE).pathname;
const CACHEABLE = /^(css|js|vendor|icons)\//;
const PRECACHE = ['offline.html', 'assets/icons/icon-192.png', 'assets/icons/favicon.svg'].map((u) => new URL(u, SCOPE).href);

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(STATIC).then((c) => c.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
  e.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => k.startsWith('pustakapantau-') && !k.startsWith(VERSION)).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;

  // Pindah halaman: selalu ke server; bila tidak ada koneksi tampilkan halaman offline
  if (req.mode === 'navigate') {
    e.respondWith(fetch(req).catch(() => caches.match(OFFLINE)));
    return;
  }
  // Aset statis: tampilkan dari simpanan, perbarui di belakang layar
  if (url.pathname.startsWith(ASSETS) && CACHEABLE.test(url.pathname.slice(ASSETS.length))) {
    e.respondWith(
      caches.open(STATIC).then((cache) =>
        cache.match(req).then((hit) => {
          const net = fetch(req).then((res) => { if (res.ok) cache.put(req, res.clone()); return res; }).catch(() => hit);
          return hit || net;
        })
      )
    );
  }
});
