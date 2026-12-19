/* Dahiinn P1.S4 ID-0041 LOCKED R2 */
/*
 * Offline shell and sync framework.
 *  - the service worker (/sw.js) keeps the page frame (styles, scripts, the offline page) so the app opens without a connection;
 *  - a form marked data-offline-form is stored in an outbox in this browser (IndexedDB) while there is no connection;
 *  - the outbox is sent to the single endpoint POST /sync when the connection is back; every operation has its own id,
 *    so a repeated send never creates a record twice;
 *  - an expired page (419) gets a fresh CSRF token and one retry;
 *  - at logout the outbox and the caches are emptied;
 *  - registers with sensitive fields are never put in the outbox.
 */
(function () {
    'use strict';

    var DB_NAME = 'dahiinn-offline', STORE = 'outbox';
    var badge = document.getElementById('sync-badge');
    var flushing = false;
    var lastCount = { pending: 0, failed: 0 };

    function openDb() {
        return new Promise(function (resolve, reject) {
            if (!window.indexedDB) { reject(new Error('no indexeddb')); return; }
            var req = indexedDB.open(DB_NAME, 1);
            req.onupgradeneeded = function () { req.result.createObjectStore(STORE, { keyPath: 'id' }); };
            req.onsuccess = function () { resolve(req.result); };
            req.onerror = function () { reject(req.error); };
        });
    }
    function tx(mode, fn) {
        return openDb().then(function (db) {
            return new Promise(function (resolve, reject) {
                var t = db.transaction(STORE, mode);
                var store = t.objectStore(STORE);
                var out = fn(store);
                t.oncomplete = function () { resolve(out && out.result !== undefined ? out.result : undefined); db.close(); };
                t.onerror = function () { reject(t.error); db.close(); };
            });
        });
    }
    function all() { return tx('readonly', function (s) { return s.getAll(); }).then(function (r) { return r || []; }); }
    function put(op) { return tx('readwrite', function (s) { return s.put(op); }); }
    function del(id) { return tx('readwrite', function (s) { return s.delete(id); }); }
    function clearAll() { return tx('readwrite', function (s) { return s.clear(); }); }

    function uuid() {
        if (window.crypto && crypto.randomUUID) { return crypto.randomUUID(); }
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
            var r = Math.random() * 16 | 0; return (c === 'x' ? r : (r & 3 | 8)).toString(16);
        });
    }

    function csrf() { var m = document.querySelector('meta[name="csrf-token"]'); return m ? m.getAttribute('content') : ''; }

    function paint(state, text) {
        if (!badge) { return; }
        badge.setAttribute('data-state', state);
        badge.textContent = text;
    }
    function status() {
        return all().then(function (ops) {
            var failed = ops.filter(function (o) { return o.state === 'failed'; }).length;
            var pending = ops.length - failed;
            lastCount = { pending: pending, failed: failed };
            if (!navigator.onLine) { paint('offline', 'Offline' + (pending ? ' - ' + pending + ' waiting' : '')); }
            else if (flushing) { paint('syncing', 'Syncing...'); }
            else if (failed) { paint('attention', 'Needs attention (' + failed + ')'); }
            else if (pending) { paint('syncing', 'Syncing ' + pending + '...'); }
            else { paint('online', 'Online'); }
        }).catch(function () { paint(navigator.onLine ? 'online' : 'offline', navigator.onLine ? 'Online' : 'Offline'); });
    }

    function send(ops, retried) {
        return fetch('/sync', {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ ops: ops })
        }).then(function (res) {
            if (res.status === 419 && !retried) {
                return fetch('/sync/token', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.ok ? r.json() : Promise.reject(new Error('token')); })
                    .then(function (j) {
                        var m = document.querySelector('meta[name="csrf-token"]');
                        if (m && j.token) { m.setAttribute('content', j.token); }
                        return send(ops, true);
                    });
            }
            return res;
        });
    }

    function flush() {
        if (flushing || !navigator.onLine) { return Promise.resolve(); }
        return all().then(function (ops) {
            var todo = ops.filter(function (o) { return o.state !== 'failed'; }).slice(0, 50);
            if (!todo.length) { return status(); }
            flushing = true;
            paint('syncing', 'Syncing...');
            var payload = todo.map(function (o) { return { id: o.id, type: o.type, register: o.register, record_id: o.record_id || null, fields: o.fields || {} }; });
            return send(payload, false).then(function (res) {
                if (res.status === 401 || res.status === 403 || res.status === 419) {
                    paint('attention', 'Sign in again to send ' + todo.length + ' waiting change(s)');
                    return null;
                }
                if (!res.ok) { throw new Error('status ' + res.status); }
                return res.json();
            }).then(function (json) {
                if (!json) { return; }
                return Promise.all((json.results || []).map(function (r) {
                    var op = todo.filter(function (o) { return o.id === r.id; })[0];
                    if (r.status === 'ok' || r.status === 'duplicate') { return del(r.id); }
                    if (op) { op.state = 'failed'; op.error = r.message; return put(op); }
                }));
            }).catch(function () { /* the connection dropped again: the operations stay in the outbox */ }).then(function () {
                flushing = false;
                return status();
            });
        });
    }

    window.DahiinnOffline = {
        queue: function (op) {
            op.id = uuid(); op.state = 'pending'; op.created = Date.now();
            return put(op).then(status).then(function () { return op.id; });
        },
        flush: flush, status: status,
        clear: function () { return clearAll().catch(function () {}); }
    };

    // Forms that may be filled in while offline.
    document.querySelectorAll('form[data-offline-form]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (navigator.onLine) { return; }
            e.preventDefault();
            var fields = {};
            new FormData(form).forEach(function (v, k) {
                if (k === '_token' || k === '_method' || (window.File && v instanceof File)) { return; }
                fields[k] = v;
            });
            window.DahiinnOffline.queue({ type: form.getAttribute('data-op'), register: form.getAttribute('data-register'), fields: fields })
                .then(function () {
                    var note = form.querySelector('.offline-msg') || document.createElement('div');
                    note.className = 'alert alert-warn offline-msg';
                    note.textContent = 'You are offline. This entry is saved on this device and will be sent when the connection is back.';
                    form.appendChild(note);
                    form.reset();
                })
                .catch(function () { window.alert('This device could not keep the entry. Please try again when you are online.'); });
        });
    });

    // Sign out: send what can be sent, warn about the rest, then empty the outbox and the caches.
    document.querySelectorAll('form[data-logout]').forEach(function (form) {
        var done = false;
        form.addEventListener('submit', function (e) {
            if (done) { return; }
            e.preventDefault();
            flush().then(function () { return all(); }).then(function (ops) {
                if (ops.length && !window.confirm(ops.length + ' change(s) made offline were not sent yet and will be deleted if you sign out now. Sign out anyway?')) { return null; }
                return clearAll().catch(function () {}).then(function () {
                    if (window.caches) { return caches.keys().then(function (keys) { return Promise.all(keys.map(function (k) { return caches.delete(k); })); }); }
                }).then(function () {
                    if (navigator.serviceWorker && navigator.serviceWorker.controller) { navigator.serviceWorker.controller.postMessage({ type: 'clear-caches' }); }
                    done = true;
                    form.submit();
                });
            }).catch(function () { done = true; form.submit(); });
        });
    });

    if (badge) {
        badge.addEventListener('click', function () {
            if (!lastCount.failed) { return; }
            all().then(function (ops) {
                var bad = ops.filter(function (o) { return o.state === 'failed'; });
                var text = bad.map(function (o) { return '- ' + (o.register || '') + ': ' + (o.error || 'not accepted'); }).join('\n');
                if (window.confirm('These changes were not accepted by the server:\n' + text + '\n\nDelete them from this device?')) {
                    return Promise.all(bad.map(function (o) { return del(o.id); })).then(status);
                }
            });
        });
    }

    // Unread count on the bell.
    function bell() {
        var el = document.querySelector('[data-bell-count]');
        if (!el || !navigator.onLine) { return; }
        fetch('/notifications/count', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (j) { if (j) { el.textContent = String(j.unread); el.hidden = !j.unread; } })
            .catch(function () {});
    }

    window.addEventListener('online', function () { flush(); bell(); });
    window.addEventListener('offline', status);
    setInterval(function () { flush(); }, 30000);
    setInterval(bell, 60000);
    status().then(flush);

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () { navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () {}); });
    }
})();
