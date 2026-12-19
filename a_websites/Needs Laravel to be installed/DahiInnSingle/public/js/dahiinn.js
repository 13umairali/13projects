/* Dahiinn P8.S3 ID-0004 LOCKED R2 */
/* Dahiinn P1.S3 ID-0033 LOCKED R9 */
(function () {
    'use strict';

    // Back button: one step back in the browser history, or Home when there is no history.
    document.querySelectorAll('[data-back]').forEach(function (a) {
        a.addEventListener('click', function (e) {
            if (window.history.length > 1) {
                e.preventDefault();
                window.history.back();
            }
        });
    });

    // Selects that submit their form when changed (the property switcher).
    document.querySelectorAll('[data-autosubmit]').forEach(function (s) {
        s.addEventListener('change', function () {
            if (s.form) { s.form.submit(); }
        });
    });

    // Hotel web address preview on the registration page.
    function slugify(text) {
        return String(text || '')
            .toLowerCase()
            .normalize('NFKD')
            .replace(/[̀-ͯ]/g, '')
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '');
    }
    var source = document.querySelector('[data-slug-source]');
    var preview = document.getElementById('url-preview');
    if (source && preview) {
        var pattern = preview.getAttribute('data-pattern') || '{slug}';
        var update = function () {
            var slug = slugify(source.value);
            preview.textContent = pattern.replace('{slug}', slug !== '' ? slug : 'your-hotel-name');
        };
        source.addEventListener('input', update);
        update();
    }

    // Country choice fills currency and time zone (only while the user has not typed their own value).
    document.querySelectorAll('select[data-autofill="country"]').forEach(function (sel) {
        var cur = document.querySelector('[data-fill-currency]');
        var tz = document.querySelector('[data-fill-timezone]');
        [cur, tz].forEach(function (el) {
            if (el) { el.addEventListener('change', function () { el.setAttribute('data-touched', '1'); }); }
            if (el && el.tagName === 'INPUT') { el.addEventListener('input', function () { el.setAttribute('data-touched', '1'); }); }
        });
        sel.addEventListener('change', function () {
            var opt = sel.options[sel.selectedIndex];
            if (!opt) { return; }
            if (cur && !cur.getAttribute('data-touched') && opt.getAttribute('data-currency')) { cur.value = opt.getAttribute('data-currency'); }
            if (tz && !tz.getAttribute('data-touched') && opt.getAttribute('data-tz')) { tz.value = opt.getAttribute('data-tz'); }
        });
    });

    // Role choice shows the matching property fields (one property, several properties, whole chain).
    document.querySelectorAll('select[data-role-select]').forEach(function (sel) {
        var scopes = {};
        try { scopes = JSON.parse(sel.getAttribute('data-scopes') || '{}'); } catch (e) { scopes = {}; }
        var update = function () {
            var scope = scopes[sel.value] || 'property';
            document.querySelectorAll('[data-show-for]').forEach(function (el) {
                el.hidden = el.getAttribute('data-show-for') !== scope;
            });
        };
        sel.addEventListener('change', update);
        update();
    });

    // Copy button (temporary password).
    document.querySelectorAll('[data-copy]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = document.querySelector(btn.getAttribute('data-copy'));
            if (!target) { return; }
            var text = target.textContent.trim();
            var done = function () { btn.textContent = 'Copied'; };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(done, function () { window.prompt('Copy this password:', text); });
            } else {
                window.prompt('Copy this password:', text);
            }
        });
    });

    // Questions before an action (data-confirm) are asked by dahiinn-engine.js on every page: one question, only for the button or form that has it.

    // Settings tree: the box in front of a section ticks or clears all its sub-features, and shows "some" when mixed.
    document.querySelectorAll('[data-module]').forEach(function (box) {
        var all = box.querySelector('[data-all]');
        var items = Array.prototype.slice.call(box.querySelectorAll('.tree-feats input[type=checkbox]'));
        if (!all || !items.length) { return; }
        var sync = function () {
            var on = items.filter(function (i) { return i.checked; }).length;
            all.checked = on === items.length;
            all.indeterminate = on > 0 && on < items.length;
        };
        all.addEventListener('change', function () {
            items.forEach(function (i) { if (!i.disabled) { i.checked = all.checked; } });
            sync();
        });
        items.forEach(function (i) { i.addEventListener('change', sync); });
        sync();
    });

    // Web view: the menu button (small screens), the search box of the left menu, and the height of the header.
    var topbar = document.querySelector('.topbar');
    if (topbar) { document.documentElement.style.setProperty('--topbar-h', topbar.offsetHeight + 'px'); }
    var navBtn = document.querySelector('[data-navtoggle]');
    if (navBtn) {
        navBtn.addEventListener('click', function () { document.body.classList.toggle('nav-open'); });
    }
    var sbFilter = document.getElementById('sb-filter');
    if (sbFilter) {
        sbFilter.addEventListener('input', function () {
            var q = sbFilter.value.trim().toLowerCase();
            document.querySelectorAll('#sidebar [data-sb-item]').forEach(function (el) {
                var hit = q === '' || (el.getAttribute('data-sb-text') || '').indexOf(q) !== -1;
                el.hidden = !hit;
                if (el.tagName === 'DETAILS' && q !== '' && hit) { el.open = true; }
            });
        });
    }

    // Help assistant: opens a small panel, sends the question to the server and shows the answer with links.
    var assistant = document.getElementById('assistant');
    if (assistant) {
        var toggle = document.getElementById('assistant-toggle');
        var panel = document.getElementById('assistant-panel');
        var log = document.getElementById('assistant-log');
        var form = document.getElementById('assistant-form');
        var input = document.getElementById('assistant-q');
        var token = document.querySelector('meta[name="csrf-token"]');
        var add = function (text, me, links) {
            var d = document.createElement('div');
            d.className = 'msg' + (me ? ' me' : '');
            d.textContent = text;
            if (links && links.length) {
                var l = document.createElement('div');
                l.className = 'links';
                links.forEach(function (k) {
                    var a = document.createElement('a');
                    a.href = k.url;
                    a.textContent = k.label;
                    l.appendChild(a);
                });
                d.appendChild(l);
            }
            log.appendChild(d);
            log.scrollTop = log.scrollHeight;
        };
        toggle.addEventListener('click', function () {
            var open = panel.hidden;
            panel.hidden = !open;
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) { input.focus(); }
        });
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var q = input.value.trim();
            if (q.length < 2) { return; }
            add(q, true);
            input.value = '';
            fetch(assistant.getAttribute('data-url'), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token ? token.getAttribute('content') : '' },
                body: JSON.stringify({ question: q })
            }).then(function (r) { return r.json(); }).then(function (j) {
                add(j.answer || '...', false, j.links);
            }).catch(function () {
                add('The help assistant could not be reached. Please try again.', false);
            });
        });
    }
})();
