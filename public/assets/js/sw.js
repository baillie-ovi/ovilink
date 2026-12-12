/* OviLink service worker — installable app shell, no tracking, no private caching.
   - Static assets (/assets/*): stale-while-revalidate.
   - Pages: network first; only a tiny offline notice is shown when the network is down.
   - Dashboard, API and account pages are NEVER cached. */
var VERSION = '__VERSION__';
var BASE = '__BASE__';
var CACHE = 'ovilink-static-' + VERSION;
var OFFLINE = '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Offline</title>' +
  '<body style="font:16px system-ui;display:grid;place-items:center;min-height:100vh;margin:0;background:#0C0D11;color:#ECEDF2;text-align:center"><div><h1 style="font-size:22px">You’re offline</h1><p style="color:#A4A6B2">Reconnect and try again — your changes are saved on the server.</p></div>';

self.addEventListener('install', function (e) { self.skipWaiting(); });
self.addEventListener('activate', function (e) {
  e.waitUntil(caches.keys().then(function (keys) {
    return Promise.all(keys.filter(function (k) { return k.indexOf('ovilink-static-') === 0 && k !== CACHE; }).map(function (k) { return caches.delete(k); }));
  }).then(function () { return self.clients.claim(); }));
});
self.addEventListener('fetch', function (e) {
  var req = e.request;
  if (req.method !== 'GET') return;
  var url = new URL(req.url);
  if (url.origin !== location.origin) return;
  var path = url.pathname.slice(BASE.length) || '/';
  if (path.indexOf('/assets/') === 0) {
    e.respondWith(caches.open(CACHE).then(function (c) {
      return c.match(req).then(function (hit) {
        var net = fetch(req).then(function (res) { if (res.ok) c.put(req, res.clone()); return res; }).catch(function () { return hit; });
        return hit || net;
      });
    }));
    return;
  }
  if (req.mode === 'navigate') {
    e.respondWith(fetch(req).catch(function () { return new Response(OFFLINE, { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8' } }); }));
  }
});
