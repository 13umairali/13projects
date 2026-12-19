/* Dahiinn P1.S4 ID-0040 LOCKED R2 */
(function () {
    'use strict';

    // Buttons and forms that ask before they act.
    document.addEventListener('click', function (e) {
        var el = e.target.closest ? e.target.closest('[data-confirm]') : null;
        if (el && el.tagName !== 'FORM' && !window.confirm(el.getAttribute('data-confirm'))) {
            e.preventDefault();
            e.stopPropagation();
        }
    }, true);
    document.querySelectorAll('form[data-confirm]').forEach(function (f) {
        f.addEventListener('submit', function (e) {
            if (!window.confirm(f.getAttribute('data-confirm'))) { e.preventDefault(); }
        });
    });

    // List toolkit: select all, count, "select all that match", print / export of the ticked rows.
    var form = document.getElementById('bulk-form');
    if (form) {
        var head = form.querySelector('[data-select-all]');
        var bar = form.querySelector('[data-bulkbar]');
        var count = form.querySelector('[data-bulk-count]');
        var wrap = form.querySelector('[data-all-wrap]');
        var allBox = form.querySelector('[data-all-matching]');
        var rows = function () { return Array.prototype.slice.call(form.querySelectorAll('[data-row]')); };
        var total = parseInt(form.getAttribute('data-total') || '0', 10);

        var refresh = function () {
            var n = rows().filter(function (r) { return r.checked; }).length;
            if (count) { count.textContent = String(n); }
            if (bar) { bar.hidden = n === 0; }
            if (head) { head.checked = n > 0 && n === rows().length; head.indeterminate = n > 0 && n < rows().length; }
            if (wrap) { wrap.hidden = !(head && head.checked && total > rows().length); }
            if (allBox && wrap && wrap.hidden) { allBox.checked = false; }
        };
        if (head) {
            head.addEventListener('change', function () {
                rows().forEach(function (r) { r.checked = head.checked; });
                refresh();
            });
        }
        form.addEventListener('change', function (e) { if (e.target.matches && e.target.matches('[data-row]')) { refresh(); } });
        refresh();
    }
    document.querySelectorAll('[data-selected-link]').forEach(function (a) {
        a.addEventListener('click', function (e) {
            var ids = Array.prototype.slice.call(document.querySelectorAll('[data-row]:checked')).map(function (r) { return r.value; });
            if (ids.length === 0) { return; }
            e.preventDefault();
            var url = new URL(a.href, window.location.href);
            url.searchParams.set('ids', ids.join(','));
            if (a.target === '_blank') { window.open(url.toString(), '_blank', 'noopener'); } else { window.location.href = url.toString(); }
        });
    });
})();
