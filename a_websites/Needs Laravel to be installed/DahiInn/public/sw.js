/* Dahiinn P8.S15 ID-0004 LOCKED R1 */
/* Dahiinn service worker (sub-phase 1.4). Keeps only the page frame: styles, scripts, icon and the offline page.
   Pages with hotel data are never stored here. */
var VERSION = 'dahiinn-shell-v8.15';
var SHELL = ['/offline', '/css/dahiinn.css', '/css/dahiinn-engine.css', '/js/dahiinn.js', '/js/dahiinn-engine.js', '/js/dahiinn-offline.js', '/css/dahiinn-mobile.css', '/js/dahiinn-mobile.js', '/icons/dahiinn-192.png', '/icons/dahiinn-512.png', '/icons/apple-touch-icon.png', '/manifest.webmanifest', '/icons/dahiinn.svg'];

self.addEventListener('install', function (event) {
    event.waitUntil(caches.open(VERSION).then(function (cache) {
        return Promise.all(SHELL.map(function (url) { return cache.add(url).catch(function () {}); }));
    }).then(function () { return self.skipWaiting(); }));
});

self.addEventListener('activate', function (event) {
    event.waitUntil(caches.keys().then(function (keys) {
        return Promise.all(keys.filter(function (k) { return k !== VERSION; }).map(function (k) { return caches.delete(k); }));
    }).then(function () { return self.clients.claim(); }));
});

self.addEventListener('message', function (event) {
    if (event.data && event.data.type === 'clear-caches') {
        event.waitUntil(caches.keys().then(function (keys) { return Promise.all(keys.map(function (k) { return caches.delete(k); })); }));
    }
});

self.addEventListener('fetch', function (event) {
    var req = event.request;
    if (req.method !== 'GET') { return; }
    var url = new URL(req.url);
    if (url.origin !== self.location.origin) { return; }

    if (req.mode === 'navigate') {
        event.respondWith(fetch(req).catch(function () { return caches.match('/offline'); }));
        return;
    }
    if (/\.(css|js|svg|png|ico|webmanifest)$/.test(url.pathname) && url.pathname !== '/sw.js') {
        event.respondWith(caches.match(req).then(function (hit) {
            var net = fetch(req).then(function (res) {
                if (res && res.ok) { var copy = res.clone(); caches.open(VERSION).then(function (c) { c.put(req, copy); }); }
                return res;
            }).catch(function () { return hit; });
            return hit || net;
        }));
    }
});
