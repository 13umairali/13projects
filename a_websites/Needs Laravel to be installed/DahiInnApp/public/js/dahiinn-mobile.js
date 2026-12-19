/* Dahiinn P8.S1 ID-0005 LOCKED R1 */
/* Dahiinn sub-phase 8.1: phone helpers. Adds a bottom bar and a "More" sheet, labels table cells for card view, and the install button. */
(function () {
    'use strict';
    var BAR = 899;

    // 1. Tables: wrap the loose ones so they scroll, and label the cells of small lists for card view.
    document.querySelectorAll('table').forEach(function (t) {
        if (!t.closest('.table-wrap') && !t.closest('.matrix-wrap')) {
            var w = document.createElement('div');
            w.className = 'table-wrap';
            t.parentNode.insertBefore(w, t);
            w.appendChild(t);
        }
        if (!t.classList.contains('list') || t.classList.contains('matrix') || t.classList.contains('no-stack')) { return; }
        var ths = t.querySelectorAll('thead th');
        if (ths.length < 2 || ths.length > 7 || t.querySelector('th[colspan]')) { return; }
        var labels = Array.prototype.map.call(ths, function (th) { return th.textContent.trim(); });
        t.querySelectorAll('tbody tr').forEach(function (tr) {
            Array.prototype.forEach.call(tr.children, function (td, i) {
                if (td.tagName === 'TD' && !td.hasAttribute('colspan') && labels[i] !== undefined) { td.setAttribute('data-label', labels[i]); }
            });
        });
        t.classList.add('m-stack');
    });

    // 2. Bottom bar: Back, Home, Alerts, More.
    var topRight = document.querySelector('.topright');
    var home = document.querySelector('.brand');
    if (!home || !document.querySelector('.topbar')) { return; }
    var bell = document.querySelector('.bell');
    var count = document.querySelector('[data-bell-count]');
    var bar = document.createElement('nav');
    bar.className = 'mbar';
    bar.setAttribute('aria-label', 'Main');
    function item(tag, icon, label, href) {
        var el = document.createElement(tag);
        if (href) { el.href = href; }
        el.innerHTML = '<span class="mi" aria-hidden="true">' + icon + '</span><span>' + label + '</span>';
        return el;
    }
    var back = item('button', '‹', 'Back');
    back.type = 'button';
    back.addEventListener('click', function () { if (history.length > 1) { history.back(); } else { location.href = home.href; } });
    bar.appendChild(back);
    bar.appendChild(item('a', '⌂', 'Home', home.href));
    if (bell) {
        var al = item('a', '✉', 'Alerts', bell.href);
        var badge = document.createElement('span');
        badge.className = 'mcount';
        function syncBadge() {
            var n = count ? parseInt(count.textContent, 10) : 0;
            badge.textContent = n > 99 ? '99+' : String(n || '');
            badge.hidden = !n;
        }
        syncBadge();
        if (count && window.MutationObserver) { new MutationObserver(syncBadge).observe(count, { childList: true, characterData: true, subtree: true }); }
        al.appendChild(badge);
        bar.appendChild(al);
    }
    var nav = document.querySelector('[data-navtoggle]');
    if (nav) {
        var mn = item('button', '☰', 'Menu');
        mn.type = 'button';
        mn.addEventListener('click', function () { nav.click(); });
        bar.appendChild(mn);
    }
    var more = item('button', '⋯', 'More');
    more.type = 'button';
    bar.appendChild(more);
    document.body.appendChild(bar);

    // 3. The More sheet reuses the real links and forms of the top bar, so permissions stay exactly the same.
    var bg = document.createElement('div');
    bg.className = 'msheet-bg';
    bg.hidden = true;
    var sheet = document.createElement('div');
    sheet.className = 'msheet';
    sheet.setAttribute('role', 'dialog');
    sheet.hidden = true;
    sheet.innerHTML = '<h3>More</h3>';
    function addLinks(root) {
        if (!root) { return; }
        root.querySelectorAll('a.toplink, a.btn').forEach(function (a) {
            var c = document.createElement('a');
            c.href = a.href;
            c.textContent = a.textContent.replace(/\d+$/, '').trim();
            sheet.appendChild(c);
        });
    }
    addLinks(topRight);
    document.querySelectorAll('.topbar form.theme-form').forEach(function (f) {
        var b = f.querySelector('button');
        if (!b) { return; }
        var row = document.createElement('button');
        row.type = 'button';
        row.className = 'mrow';
        row.textContent = b.textContent.trim();
        row.addEventListener('click', function () { f.submit(); });
        sheet.appendChild(row);
    });
    var lo = document.querySelector('form[data-logout]');
    if (lo) {
        var out = document.createElement('button');
        out.type = 'button';
        out.className = 'mrow';
        out.textContent = lo.querySelector('button') ? lo.querySelector('button').textContent.trim() : 'Logout';
        out.addEventListener('click', function () { var b = lo.querySelector('button'); if (b) { b.click(); } });
        sheet.appendChild(out);
    }
    var note = document.createElement('div');
    note.className = 'mnote';
    note.hidden = true;
    var installBtn = document.createElement('button');
    installBtn.type = 'button';
    installBtn.className = 'mrow';
    installBtn.textContent = 'Install the app';
    installBtn.hidden = true;
    sheet.appendChild(installBtn);
    sheet.appendChild(note);
    document.body.appendChild(bg);
    document.body.appendChild(sheet);
    function open(o) { sheet.hidden = !o; bg.hidden = !o; }
    more.addEventListener('click', function () { open(sheet.hidden); });
    bg.addEventListener('click', function () { open(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { open(false); } });

    // 4. Install: Android/Chrome shows a real button; iPhone shows the steps (Safari has no install button).
    var standalone = (window.matchMedia && matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone === true;
    var deferred = null;
    window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); deferred = e; installBtn.hidden = standalone; });
    installBtn.addEventListener('click', function () {
        if (!deferred) { return; }
        deferred.prompt();
        deferred.userChoice.then(function () { deferred = null; installBtn.hidden = true; });
    });
    window.addEventListener('appinstalled', function () { installBtn.hidden = true; note.hidden = true; });
    if (!standalone && /iphone|ipad|ipod/i.test(navigator.userAgent)) {
        note.hidden = false;
        note.textContent = 'To install on iPhone or iPad: open this site in Safari, tap the Share button, then "Add to Home Screen".';
    }
    window.addEventListener('resize', function () { if (window.innerWidth > BAR) { open(false); } });
})();
