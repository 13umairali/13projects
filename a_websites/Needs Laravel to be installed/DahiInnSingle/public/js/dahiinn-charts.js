/* Dahiinn P8.S9 ID-0004 LOCKED R1 */
/* Dahiinn P8.S9 ID-0052 LOCKED R1 */
/*
 * Dahiinn charts kit: plain JavaScript and inline SVG. No library, no CDN, works offline.
 * - Every colour is a CSS variable (--ch-1 ... --ch-7, --ch-text, --ch-label, --ch-grid, --ch-track, --dash-card). No colour is written in this file.
 * - Sharp: no blur, no glow and no filter anywhere.
 * - Bad data never breaks a chart: text, nulls, NaN and negative numbers become zero; long lists are limited; long labels are shortened.
 * Data shapes (the server calculates the numbers):
 *   area {labels, series:[{name, values}]}      mirror {labels, up, down}            tubes {items:[{label, value 0..100}]}
 *   rings {steps:[{label, value}]}              hbars {items:[{label, value, max?}]}  donut {segments:[{label, value}], center}
 *   gauge {value, max, label}                   radar {axes, series:[{name, values}]} barline {labels, bars, line}
 *   mountains {labels, series}                  monthbars {values (12)}               tabs {tabs:[{label, chart, data}]}
 *   wheel {phases:[{label, done | value}]}
 *   funnel {steps:[{label, value}]}             waterfall {items:[{label, value (may be negative)}], total?}   bullet {items:[{label, value, target?, max?}]}
 *   heatmap {rows:[labels], cols:[labels], values:[[numbers]], max?}
 *   table {columns:[{label, align?, kind?:'bar', good?, bad?, dir?:'high'|'low'}], rows:[[cell]]}   cell = text, number or {v, tone?:'good'|'warn'|'bad'}
 *   matrix {rowsLabel?, cols:[labels], rows:[{label, values:[numbers]}], totals?:true}
 * Dashboard JSON: {asOf, currency?, kpis:[{label, value, hint?, target?:{label,pct}, change?:{text,dir,good}, spark?:[numbers]}], charts:[{id, type, title, sub?, size, data, error?}],
 *   slicers?:[{param,label,value,options:[{id,label}]}], filters?:[{param,label,value}]}
 * Power BI style (only when Settings allows it): KPI cards with target, change and sparkline; slicers; click a bar or month to filter the other charts (hbars/monthbars items carry id and data.click = the filter name); full screen per chart.
 */
(function (global) {
    'use strict';

    var uid = 0;
    var CFG = { types: {}, export: true, topN: 8, maxPoints: 400, powerbi: false, savedViews: false, locale: undefined, labels: {} };
    var TYPES = ['area', 'mirror', 'tubes', 'rings', 'hbars', 'donut', 'gauge', 'radar', 'barline', 'mountains', 'monthbars', 'tabs', 'wheel', 'funnel', 'waterfall', 'bullet', 'heatmap', 'table', 'matrix'];
    var TXT = {
        empty: 'No data yet. Add entries to see your own numbers here.',
        loading: 'Loading...',
        error: 'This chart could not be loaded.',
        retry: 'Try again',
        off: 'This chart type is switched off in Settings.',
        nums: 'Show numbers',
        other: 'Other',
        asof: 'As of',
        offline: 'You are offline. Showing the last loaded figures.',
        full: 'Full screen',
        close: 'Close',
        clear: 'Clear filters',
        target: 'Target',
        views: 'Views',
        pickView: 'Choose a saved view',
        saveView: 'Save view',
        delView: 'Delete view',
        viewName: 'Name this view',
        good: 'good',
        watch: 'watch',
        low: 'low'
    };

    /* ------------------------------------------------------------ helpers ------------------------------------------------------------ */

    function esc(s) {
        return String(s === null || s === undefined ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function num(v) {
        var n = typeof v === 'number' ? v : parseFloat(v);
        return isFinite(n) ? n : 0;
    }
    function pos(v) {
        var n = num(v);
        return n < 0 ? 0 : n;
    }
    function arr(v) {
        return Object.prototype.toString.call(v) === '[object Array]' ? v : [];
    }
    function short(s, n) {
        s = String(s === null || s === undefined ? '' : s);
        return s.length > n ? s.slice(0, n - 1) + '…' : s;
    }
    function fmt(n) {
        n = num(n);
        try {
            return n.toLocaleString(CFG.locale || undefined, { maximumFractionDigits: 2 });
        } catch (e) {
            return String(Math.round(n * 100) / 100);
        }
    }
    function r1(n) {
        return Math.round(n * 10) / 10;
    }
    function col(i) {
        return 'var(--ch-' + ((((i % 7) + 7) % 7) + 1) + ')';
    }
    /* two shades of the same theme colour: the colour itself and the colour mixed with the text colour of the theme */
    function deep(i) {
        return 'color-mix(in srgb, ' + col(i) + ' 72%, var(--ch-text))';
    }
    function id(p) {
        uid += 1;
        return 'dch' + p + uid;
    }
    function open(w, h, label) {
        return '<svg class="dch-svg' + (w >= 600 ? ' w' : '') + '" viewBox="0 0 ' + w + ' ' + h + '" role="img" aria-label="' + esc(label) + '" shape-rendering="geometricPrecision" xmlns="http://www.w3.org/2000/svg">';
    }
    /* a solid blend of two theme colours; the area ones fade into the card colour, never into transparency */
    function grad(gid, c1, c2, vertical) {
        return '<linearGradient id="' + gid + '" x1="0" y1="0" x2="' + (vertical === false ? 1 : 0) + '" y2="' + (vertical === false ? 0 : 1) + '">' +
            '<stop offset="0" style="stop-color:' + c1 + '"/><stop offset="1" style="stop-color:' + c2 + '"/></linearGradient>';
    }
    function niceMax(m) {
        if (!(m > 0)) { return 1; }
        var p = Math.pow(10, Math.floor(Math.log(m) / Math.LN10));
        var f = m / p;
        var n = f <= 1 ? 1 : f <= 2 ? 2 : f <= 2.5 ? 2.5 : f <= 5 ? 5 : 10;
        return n * p;
    }
    function smooth(pts, top, bottom) {
        if (!pts.length) { return ''; }
        var d = 'M' + r1(pts[0][0]) + ',' + r1(pts[0][1]);
        for (var i = 0; i < pts.length - 1; i++) {
            var p0 = pts[i - 1] || pts[i], p1 = pts[i], p2 = pts[i + 1], p3 = pts[i + 2] || p2;
            var c1y = Math.min(bottom, Math.max(top, p1[1] + (p2[1] - p0[1]) / 6));
            var c2y = Math.min(bottom, Math.max(top, p2[1] - (p3[1] - p1[1]) / 6));
            d += 'C' + r1(p1[0] + (p2[0] - p0[0]) / 6) + ',' + r1(c1y) + ' ' + r1(p2[0] - (p3[0] - p1[0]) / 6) + ',' + r1(c2y) + ' ' + r1(p2[0]) + ',' + r1(p2[1]);
        }
        return d;
    }
    function polar(cx, cy, r, deg) {
        var a = (deg - 90) * Math.PI / 180;
        return [cx + r * Math.cos(a), cy + r * Math.sin(a)];
    }
    function arc(cx, cy, r, a0, a1) {
        var s = polar(cx, cy, r, a0), e = polar(cx, cy, r, a1);
        return 'M' + r1(s[0]) + ',' + r1(s[1]) + 'A' + r + ',' + r + ' 0 ' + ((a1 - a0) > 180 ? 1 : 0) + ' 1 ' + r1(e[0]) + ',' + r1(e[1]);
    }
    function slice(cx, cy, r0, r1, a0, a1) {
        if (a1 - a0 >= 359.99) { a1 = a0 + 359.99; }
        var s0 = polar(cx, cy, r1, a0), e0 = polar(cx, cy, r1, a1), s1 = polar(cx, cy, r0, a1), e1 = polar(cx, cy, r0, a0);
        var big = (a1 - a0) > 180 ? 1 : 0;
        return 'M' + r1x(s0) + 'A' + r1 + ',' + r1 + ' 0 ' + big + ' 1 ' + r1x(e0) + 'L' + r1x(s1) + 'A' + r0 + ',' + r0 + ' 0 ' + big + ' 0 ' + r1x(e1) + 'Z';
    }
    function r1x(p) {
        return r1(p[0]) + ',' + r1(p[1]);
    }
    function tip(title, lines) {
        return ' data-tip="' + esc([title].concat(lines || []).join('\n')) + '"';
    }
    function limit(list, n) {
        return list.length > n ? list.slice(0, n) : list;
    }
    function labelsOf(d, n) {
        var l = arr(d && d.labels).map(function (x) { return String(x === null || x === undefined ? '' : x); });
        while (l.length < n) { l.push(String(l.length + 1)); }
        return l;
    }
    function monthNames() {
        var out = [];
        for (var i = 0; i < 12; i++) {
            try {
                out.push(new Date(2024, i, 1).toLocaleDateString(CFG.locale || undefined, { month: 'short' }));
            } catch (e) {
                out.push(['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'][i]);
            }
        }
        return out;
    }
    function xLabelsSvg(labels, xs, y, maxFit) {
        var step = Math.max(1, Math.ceil(labels.length / maxFit)), out = '';
        for (var i = 0; i < labels.length; i += step) {
            out += '<text x="' + r1(xs[i]) + '" y="' + y + '" text-anchor="middle">' + esc(short(labels[i], 10)) + '</text>';
        }
        return out;
    }
    function yAxis(L, R, T, B, max, ticks) {
        var out = '';
        for (var i = 0; i <= ticks; i++) {
            var y = B - (B - T) * i / ticks;
            out += '<line class="grid" x1="' + L + '" x2="' + R + '" y1="' + r1(y) + '" y2="' + r1(y) + '"/>';
            out += '<text x="' + (L - 6) + '" y="' + r1(y + 4) + '" text-anchor="end">' + esc(fmt(max * i / ticks)) + '</text>';
        }
        return out;
    }
    function legend(names) {
        if (names.length < 2) { return ''; }
        return '<ul class="dch-legend">' + names.map(function (n, i) { return '<li><i style="background:' + col(i) + '"></i>' + esc(short(n, 28)) + '</li>'; }).join('') + '</ul>';
    }
    function cleanSeries(list, n) {
        return arr(list).slice(0, 7).map(function (s, i) {
            var v = arr(s && s.values).slice(0, CFG.maxPoints).map(pos);
            while (v.length < n) { v.push(0); }
            v = v.slice(0, n);
            return { name: String((s && s.name) || ('Series ' + (i + 1))), values: v };
        });
    }
    function total(a) {
        var t = 0;
        for (var i = 0; i < a.length; i++) { t += a[i]; }
        return t;
    }

    /* each renderer returns {html, rows (for "Show numbers"), empty} */

    /* ------------------------------------------------------------ 1. smooth area line ------------------------------------------------------------ */
    function area(d) {
        var labels = limit(arr(d && d.labels), CFG.maxPoints);
        var n = labels.length;
        var series = cleanSeries(d && d.series, n);
        if (!n || !series.length) { return { empty: true }; }
        labels = labelsOf({ labels: labels }, n);
        var W = 640, H = 260, L = 46, R = 14, T = 14, B = 232;
        var max = 0, s, i;
        for (s = 0; s < series.length; s++) { for (i = 0; i < n; i++) { max = Math.max(max, series[s].values[i]); } }
        max = niceMax(max);
        var xs = [];
        for (i = 0; i < n; i++) { xs.push(n === 1 ? (L + R + W - 2 * R) / 2 : L + (W - L - R) * i / (n - 1)); }
        var y = function (v) { return B - (B - T) * v / max; };
        var defs = '', body = '';
        for (s = series.length - 1; s >= 0; s--) {
            var gid = id('a');
            defs += grad(gid, col(s), 'var(--dash-card)');
            var pts = series[s].values.map(function (v, k) { return [xs[k], y(v)]; });
            var line = smooth(pts, T, B);
            if (n > 1) { body += '<path d="' + line + 'L' + r1(xs[n - 1]) + ',' + B + 'L' + r1(xs[0]) + ',' + B + 'Z" style="fill:url(#' + gid + ')"/>'; }
            body += '<path d="' + line + '" style="fill:none;stroke:' + col(s) + ';stroke-width:2.5;stroke-linecap:round;stroke-linejoin:round"/>';
        }
        var cols = '', slot = n === 1 ? W - L - R : (W - L - R) / (n - 1);
        for (i = 0; i < n; i++) {
            var lines = series.map(function (se) { return se.name + ': ' + fmt(se.values[i]); });
            cols += '<g class="dch-col" tabindex="0"' + tip(labels[i], lines) + '><rect class="dch-hit" x="' + r1(xs[i] - slot / 2) + '" y="' + T + '" width="' + r1(slot) + '" height="' + (B - T) + '" style="fill:transparent"/>' +
                '<line class="dch-vline" x1="' + r1(xs[i]) + '" x2="' + r1(xs[i]) + '" y1="' + T + '" y2="' + B + '"/>' +
                series.map(function (se, k) { return '<circle class="dch-dot dot" cx="' + r1(xs[i]) + '" cy="' + r1(y(se.values[i])) + '" r="4.5" style="stroke:' + col(k) + '"/>'; }).join('') + '</g>';
        }
        var rows = [['']. concat(series.map(function (x) { return x.name; }))];
        for (i = 0; i < n; i++) { rows.push([labels[i]].concat(series.map(function (x) { return fmt(x.values[i]); }))); }
        return {
            html: open(W, H, 'Area chart') + '<defs>' + defs + '</defs>' + yAxis(L, W - R, T, B, max, 4) + body + xLabelsSvg(labels, xs, 252, 9) + cols + '</svg>' + legend(series.map(function (x) { return x.name; })),
            rows: rows
        };
    }

    /* ------------------------------------------------------------ 2. mirrored bars ------------------------------------------------------------ */
    function mirror(d) {
        var up = limit(arr(d && d.up).map(pos), CFG.maxPoints), down = limit(arr(d && d.down).map(pos), CFG.maxPoints);
        var n = Math.max(up.length, down.length);
        if (!n || (total(up) + total(down)) === 0) { return { empty: true }; }
        while (up.length < n) { up.push(0); }
        while (down.length < n) { down.push(0); }
        var labels = labelsOf(d, n).slice(0, n);
        var W = 640, H = 270, L = 46, R = 14, mid = 130, half = 104;
        var max = niceMax(Math.max.apply(null, up.concat(down)));
        var slot = (W - L - R) / n, bw = Math.max(4, Math.min(28, slot * 0.6));
        var g1 = id('m'), g2 = id('m');
        var out = '<defs>' + grad(g1, col(0), deep(0)) + grad(g2, col(1), deep(1)) + '</defs>';
        out += '<line class="grid" x1="' + L + '" x2="' + (W - R) + '" y1="' + mid + '" y2="' + mid + '"/>';
        out += '<text x="' + (L - 6) + '" y="' + (mid - half + 4) + '" text-anchor="end">' + esc(fmt(max)) + '</text><text x="' + (L - 6) + '" y="' + (mid + half + 4) + '" text-anchor="end">' + esc(fmt(max)) + '</text><text x="' + (L - 6) + '" y="' + (mid + 4) + '" text-anchor="end">0</text>';
        var xs = [], i;
        for (i = 0; i < n; i++) {
            var cx = L + slot * i + slot / 2, hu = half * up[i] / max, hd = half * down[i] / max;
            xs.push(cx);
            out += '<g class="dch-col" tabindex="0"' + tip(labels[i], [(CFG.labels.up || 'Up') + ': ' + fmt(up[i]), (CFG.labels.down || 'Down') + ': ' + fmt(down[i])]) + '>' +
                '<rect class="dch-hit" x="' + r1(cx - slot / 2) + '" y="10" width="' + r1(slot) + '" height="' + (2 * half + 20) + '" style="fill:transparent"/>' +
                '<rect class="dch-bar" x="' + r1(cx - bw / 2) + '" y="' + r1(mid - hu) + '" width="' + r1(bw) + '" height="' + r1(hu) + '" rx="4" style="fill:url(#' + g1 + ')"/>' +
                '<rect class="dch-bar" x="' + r1(cx - bw / 2) + '" y="' + mid + '" width="' + r1(bw) + '" height="' + r1(hd) + '" rx="4" style="fill:url(#' + g2 + ')"/></g>';
        }
        out += xLabelsSvg(labels, xs, 262, 10);
        var rows = [['', CFG.labels.up || 'Up', CFG.labels.down || 'Down']];
        for (i = 0; i < n; i++) { rows.push([labels[i], fmt(up[i]), fmt(down[i])]); }
        return { html: open(W, H, 'Mirrored bars') + out + '</svg>' + legend([CFG.labels.up || 'Up', CFG.labels.down || 'Down']), rows: rows };
    }

    /* ------------------------------------------------------------ 3. tall thin tube meters ------------------------------------------------------------ */
    function tubes(d) {
        var items = limit(arr(d && d.items), 12);
        if (!items.length) { return { empty: true }; }
        var n = items.length, slot = 70, W = Math.max(300, n * slot), H = 250, th = 150, tw = 26, top = 36;
        var pid = id('t'), out = '<defs><pattern id="' + pid + '" patternUnits="userSpaceOnUse" width="8" height="8" patternTransform="rotate(45)"><rect width="8" height="8" style="fill:var(--ch-1)"/><rect width="4" height="8" style="fill:color-mix(in srgb, var(--ch-1) 72%, var(--ch-text))"/></pattern></defs>';
        var rows = [['', '%']];
        items.forEach(function (it, i) {
            var v = Math.min(100, pos(it && it.value)), cx = slot * i + slot / 2, h = th * v / 100, label = String((it && it.label) || '');
            rows.push([label, fmt(v)]);
            out += '<g class="dch-col" tabindex="0"' + tip(label, [fmt(v) + '%']) + '>' +
                '<rect class="track" x="' + (cx - tw / 2) + '" y="' + top + '" width="' + tw + '" height="' + th + '" rx="' + tw / 2 + '"/>' +
                (h > 0 ? '<rect x="' + (cx - tw / 2) + '" y="' + r1(top + th - h) + '" width="' + tw + '" height="' + r1(h) + '" rx="' + tw / 2 + '" style="fill:' + (i === 0 ? 'url(#' + pid + ')' : col(i)) + '"/>' : '') +
                '<text class="t-main" x="' + cx + '" y="' + (top - 10) + '" text-anchor="middle" style="font-size:13px">' + esc(fmt(v)) + '%</text>' +
                '<text x="' + cx + '" y="' + (top + th + 18) + '" text-anchor="middle">' + esc(short(label, 11)) + '</text></g>';
        });
        return { html: open(W, H, 'Tube meters') + out + '</svg>', rows: rows };
    }

    /* ------------------------------------------------------------ 4. stacked rings that grow step by step ------------------------------------------------------------ */
    function rings(d) {
        var steps = limit(arr(d && d.steps), 8);
        if (!steps.length) { return { empty: true }; }
        var n = steps.length, slot = 74, W = Math.max(300, n * slot), H = 62 + n * 26 + 40, base = H - 46;
        var out = '', rows = [['', '']];
        steps.forEach(function (s, i) {
            var cx = slot * i + slot / 2, label = String((s && s.label) || ''), v = num(s && s.value);
            rows.push([label, fmt(v)]);
            var g = '';
            for (var k = 0; k <= i; k++) { g += '<circle cx="' + cx + '" cy="' + (base - k * 24) + '" r="10" style="fill:none;stroke:' + col(i) + ';stroke-width:5"/>'; }
            out += '<g class="dch-col" tabindex="0"' + tip(label, [fmt(v)]) + '>' + g + '<text x="' + cx + '" y="' + (base + 28) + '" text-anchor="middle">' + esc(short(label, 11)) + '</text>' +
                '<text class="t-main" x="' + cx + '" y="' + (base + 42) + '" text-anchor="middle">' + esc(fmt(v)) + '</text></g>';
        });
        return { html: open(W, H + 8, 'Rings growing step by step') + out + '</svg>', rows: rows };
    }

    /* ------------------------------------------------------------ 5. horizontal progress bars ------------------------------------------------------------ */
    function hbars(d) {
        var items = limit(arr(d && d.items), Math.max(CFG.topN, 12));
        if (!items.length) { return { empty: true }; }
        var vals = items.map(function (x) { return pos(x && x.value); });
        var maxAll = Math.max.apply(null, vals);
        if (!(maxAll > 0)) { return { empty: true }; }
        var W = 640, rowH = 40, H = items.length * rowH + 12, L = 160, R = 56, bw = W - L - R, rows = [['', '', '%']], out = '', defs = '';
        var click = CFG.powerbi && d && d.click ? String(d.click) : '';
        items.forEach(function (it, i) {
            var label = String((it && it.label) || ''), v = vals[i], mx = pos(it && it.max) || maxAll, p = Math.min(100, mx > 0 ? v / mx * 100 : 0), y = 6 + i * rowH, gid = id('h');
            var cid = click && it && it.id !== undefined && it.id !== null ? ' data-dch-param="' + esc(click) + '" data-dch-id="' + esc(it.id) + '" role="button"' : '';
            defs += grad(gid, col(i), deep(i), false);
            rows.push([label, fmt(v), fmt(p) + '%']);
            out += '<g class="dch-col' + (cid ? ' dch-clk' : '') + (it && it.on ? ' dch-on' : '') + '" tabindex="0"' + cid + tip(label, [fmt(v), fmt(p) + '%']) + '>' +
                '<text x="' + (L - 8) + '" y="' + (y + 19) + '" text-anchor="end" style="fill:var(--ch-text)">' + esc(short(label, 22)) + '</text>' +
                '<rect class="track" x="' + L + '" y="' + (y + 6) + '" width="' + bw + '" height="14" rx="7"/>' +
                (p > 0 ? '<rect class="dch-bar" x="' + L + '" y="' + (y + 6) + '" width="' + r1(Math.max(14, bw * p / 100)) + '" height="14" rx="7" style="fill:url(#' + gid + ')"/>' : '') +
                '<text x="' + (W - R + 8) + '" y="' + (y + 17) + '">' + esc(fmt(p)) + '%</text></g>';
        });
        return { html: open(W, H, 'Progress bars') + '<defs>' + defs + '</defs>' + out + '</svg>', rows: rows };
    }

    /* ------------------------------------------------------------ 6. donut ------------------------------------------------------------ */
    function donut(d) {
        var segs = arr(d && d.segments).map(function (s) { return { label: String((s && s.label) || ''), value: pos(s && s.value) }; }).filter(function (s) { return s.value > 0; });
        if (!segs.length) { return { empty: true }; }
        segs.sort(function (a, b) { return b.value - a.value; });
        if (segs.length > CFG.topN) {
            var rest = segs.slice(CFG.topN - 1), sum = 0;
            rest.forEach(function (s) { sum += s.value; });
            segs = segs.slice(0, CFG.topN - 1).concat([{ label: TXT.other, value: sum }]);
        }
        var tot = 0;
        segs.forEach(function (s) { tot += s.value; });
        var W = 320, H = 250, cx = 160, cy = 118, R0 = 58, R1 = 100, a = 0, out = '', rows = [['', '', '%']];
        segs.forEach(function (s, i) {
            var span = 360 * s.value / tot, p = s.value / tot * 100;
            rows.push([s.label, fmt(s.value), fmt(p) + '%']);
            out += '<path class="dch-bar edge" d="' + slice(cx, cy, R0, R1, a, a + span) + '" style="fill:' + col(i) + '"' + tip(s.label, [fmt(s.value), fmt(p) + '% of ' + fmt(tot)]) + ' tabindex="0"/>';
            a += span;
        });
        var c = d && d.center, cmain = c && typeof c === 'object' ? c.value : c, csub = c && typeof c === 'object' ? c.label : '';
        if (cmain === undefined || cmain === null || cmain === '') { cmain = fmt(tot); }
        out += '<text class="t-main" x="' + cx + '" y="' + (cy + 2) + '" text-anchor="middle" style="font-size:22px">' + esc(short(cmain, 12)) + '</text>';
        if (csub) { out += '<text x="' + cx + '" y="' + (cy + 20) + '" text-anchor="middle">' + esc(short(csub, 16)) + '</text>'; }
        return { html: open(W, H, 'Donut chart') + out + '</svg>' + legend(segs.map(function (s) { return s.label; })), rows: rows };
    }

    /* ------------------------------------------------------------ 7. half-circle gauge ------------------------------------------------------------ */
    function gauge(d) {
        var max = pos(d && d.max) || 100, v = Math.min(max, pos(d && d.value)), p = v / max;
        if (d === null || d === undefined || (d.value === undefined && d.max === undefined)) { return { empty: true }; }
        var W = 320, H = 200, cx = 160, cy = 160, r = 112, a = -90 + 180 * p, e = polar(cx, cy, r, a), gid = id('g');
        var out = '<defs>' + grad(gid, col(0), col(1), false) + '</defs>' +
            '<path class="track-s" d="' + arc(cx, cy, r, -90, 90) + '" style="stroke-width:18;stroke-linecap:round"/>' +
            (p > 0 ? '<path d="' + arc(cx, cy, r, -90, a) + '" style="fill:none;stroke:url(#' + gid + ');stroke-width:18;stroke-linecap:round"/>' +
                '<circle cx="' + r1(e[0]) + '" cy="' + r1(e[1]) + '" r="9" class="dot" style="stroke:' + col(1) + '"/>' : '') +
            '<text class="t-main" x="' + cx + '" y="' + (cy - 14) + '" text-anchor="middle" style="font-size:30px">' + esc(fmt(v)) + '</text>' +
            '<text x="' + cx + '" y="' + (cy + 8) + '" text-anchor="middle">' + esc(short((d && d.label) || '', 26)) + ' / ' + esc(fmt(max)) + '</text>' +
            '<text x="' + (cx - r) + '" y="' + (cy + 28) + '" text-anchor="middle">0</text><text x="' + (cx + r) + '" y="' + (cy + 28) + '" text-anchor="middle">' + esc(fmt(max)) + '</text>';
        return { html: open(W, H, 'Gauge') + '<g' + tip((d && d.label) || 'Gauge', [fmt(v) + ' / ' + fmt(max), fmt(p * 100) + '%']) + ' class="dch-col" tabindex="0">' + out + '</g></svg>', rows: [['', ''], [String((d && d.label) || ''), fmt(v) + ' / ' + fmt(max)]] };
    }

    /* ------------------------------------------------------------ 8. radar ------------------------------------------------------------ */
    function radar(d) {
        var axes = limit(arr(d && d.axes).map(String), 10);
        if (axes.length < 3) { return { empty: true }; }
        var series = cleanSeries(d && d.series, axes.length).slice(0, 4);
        var max = pos(d && d.max);
        if (!max) { series.forEach(function (s) { s.values.forEach(function (v) { max = Math.max(max, v); }); }); }
        if (!series.length || !(max > 0)) { return { empty: true }; }
        max = niceMax(max);
        var W = 360, H = 300, cx = 180, cy = 150, R = 100, n = axes.length, out = '', k, i;
        for (k = 1; k <= 4; k++) {
            var ring = [];
            for (i = 0; i < n; i++) { ring.push(r1x(polar(cx, cy, R * k / 4, 360 * i / n))); }
            out += '<polygon points="' + ring.join(' ') + '" style="fill:none;stroke:var(--ch-grid);stroke-width:1"/>';
        }
        for (i = 0; i < n; i++) {
            var e = polar(cx, cy, R, 360 * i / n), t = polar(cx, cy, R + 16, 360 * i / n);
            out += '<line class="grid" x1="' + cx + '" y1="' + cy + '" x2="' + r1(e[0]) + '" y2="' + r1(e[1]) + '"/><text x="' + r1(t[0]) + '" y="' + r1(t[1] + 4) + '" text-anchor="middle">' + esc(short(axes[i], 12)) + '</text>';
        }
        series.forEach(function (s, si) {
            var pts = s.values.map(function (v, j) { return r1x(polar(cx, cy, R * Math.min(1, v / max), 360 * j / n)); });
            out += '<polygon points="' + pts.join(' ') + '" style="fill:' + col(si) + ';fill-opacity:.28;stroke:' + col(si) + ';stroke-width:2.5;stroke-linejoin:round"/>';
            s.values.forEach(function (v, j) {
                var p = polar(cx, cy, R * Math.min(1, v / max), 360 * j / n);
                out += '<circle class="dch-col dot" tabindex="0" cx="' + r1(p[0]) + '" cy="' + r1(p[1]) + '" r="5" style="stroke:' + col(si) + '"' + tip(axes[j], [s.name + ': ' + fmt(v)]) + '/>';
            });
        });
        var rows = [[''].concat(series.map(function (s) { return s.name; }))];
        axes.forEach(function (a, j) { rows.push([a].concat(series.map(function (s) { return fmt(s.values[j]); }))); });
        return { html: open(W, H, 'Radar chart') + out + '</svg>' + legend(series.map(function (s) { return s.name; })), rows: rows };
    }

    /* ------------------------------------------------------------ 9. rounded bars plus a smooth line ------------------------------------------------------------ */
    function barline(d) {
        var bars = limit(arr(d && d.bars).map(pos), CFG.maxPoints), line = limit(arr(d && d.line).map(pos), CFG.maxPoints);
        var n = Math.max(bars.length, line.length);
        if (!n || (total(bars) + total(line)) === 0) { return { empty: true }; }
        while (bars.length < n) { bars.push(0); }
        while (line.length < n) { line.push(0); }
        var labels = labelsOf(d, n).slice(0, n), W = 640, H = 260, L = 46, R = 14, T = 14, B = 232;
        var max = niceMax(Math.max.apply(null, bars.concat(line))), slot = (W - L - R) / n, bw = Math.max(4, Math.min(30, slot * 0.55)), gid = id('b');
        var y = function (v) { return B - (B - T) * v / max; };
        var out = '<defs>' + grad(gid, col(0), deep(0)) + '</defs>' + yAxis(L, W - R, T, B, max, 4), xs = [], pts = [], i;
        for (i = 0; i < n; i++) {
            var cx = L + slot * i + slot / 2;
            xs.push(cx);
            pts.push([cx, y(line[i])]);
            out += '<rect class="dch-bar" x="' + r1(cx - bw / 2) + '" y="' + r1(y(bars[i])) + '" width="' + r1(bw) + '" height="' + r1(B - y(bars[i])) + '" rx="5" style="fill:url(#' + gid + ')"/>';
        }
        out += '<path d="' + smooth(pts, T, B) + '" style="fill:none;stroke:' + col(2) + ';stroke-width:2.5;stroke-linecap:round"/>';
        var nm = (d && d.names) || {}, bn = nm.bars || 'Bars', ln = nm.line || 'Line', cols = '';
        for (i = 0; i < n; i++) {
            cols += '<g class="dch-col" tabindex="0"' + tip(labels[i], [bn + ': ' + fmt(bars[i]), ln + ': ' + fmt(line[i])]) + '><rect class="dch-hit" x="' + r1(xs[i] - slot / 2) + '" y="' + T + '" width="' + r1(slot) + '" height="' + (B - T) + '" style="fill:transparent"/>' +
                '<circle class="dot" cx="' + r1(xs[i]) + '" cy="' + r1(pts[i][1]) + '" r="4" style="stroke:' + col(2) + '"/></g>';
        }
        var rows = [['', bn, ln]];
        for (i = 0; i < n; i++) { rows.push([labels[i], fmt(bars[i]), fmt(line[i])]); }
        return { html: open(W, H, 'Bars and line') + out + xLabelsSvg(labels, xs, 252, 10) + cols + '</svg>' + legend([bn, ln].map(String)), rows: rows };
    }

    /* ------------------------------------------------------------ 10. mountain curves ------------------------------------------------------------ */
    function mountains(d) {
        var labels = limit(arr(d && d.labels), CFG.maxPoints), n = labels.length, series = cleanSeries(d && d.series, n);
        if (n < 2 || !series.length) { return { empty: true }; }
        labels = labelsOf({ labels: labels }, n);
        var W = 640, H = 250, L = 46, R = 14, T = 14, B = 222, max = 0, s, i;
        series.forEach(function (se) { se.values.forEach(function (v) { max = Math.max(max, v); }); });
        if (!(max > 0)) { return { empty: true }; }
        max = niceMax(max);
        var xs = [];
        for (i = 0; i < n; i++) { xs.push(L + (W - L - R) * i / (n - 1)); }
        var y = function (v) { return B - (B - T) * v / max; }, defs = '', body = '';
        for (s = series.length - 1; s >= 0; s--) {
            var gid = id('p');
            defs += grad(gid, col(s), 'var(--dash-card)');
            var line = smooth(series[s].values.map(function (v, k) { return [xs[k], y(v)]; }), T, B);
            body += '<path d="' + line + 'L' + r1(xs[n - 1]) + ',' + B + 'L' + r1(xs[0]) + ',' + B + 'Z" style="fill:url(#' + gid + ')"/><path d="' + line + '" style="fill:none;stroke:' + col(s) + ';stroke-width:2"/>';
        }
        var cols = '', slot = (W - L - R) / (n - 1);
        for (i = 0; i < n; i++) {
            cols += '<g class="dch-col" tabindex="0"' + tip(labels[i], series.map(function (se) { return se.name + ': ' + fmt(se.values[i]); })) + '><rect class="dch-hit" x="' + r1(xs[i] - slot / 2) + '" y="' + T + '" width="' + r1(slot) + '" height="' + (B - T) + '" style="fill:transparent"/><line class="dch-vline" x1="' + r1(xs[i]) + '" x2="' + r1(xs[i]) + '" y1="' + T + '" y2="' + B + '"/></g>';
        }
        var rows = [[''].concat(series.map(function (x) { return x.name; }))];
        for (i = 0; i < n; i++) { rows.push([labels[i]].concat(series.map(function (x) { return fmt(x.values[i]); }))); }
        return { html: open(W, H, 'Mountain curves') + '<defs>' + defs + '</defs>' + yAxis(L, W - R, T, B, max, 4) + body + xLabelsSvg(labels, xs, 242, 9) + cols + '</svg>' + legend(series.map(function (x) { return x.name; })), rows: rows };
    }

    /* ------------------------------------------------------------ 11. monthly bars ------------------------------------------------------------ */
    function monthbars(d) {
        var v = arr(d && d.values).slice(0, 12).map(pos);
        while (v.length < 12) { v.push(0); }
        if (total(v) === 0) { return { empty: true }; }
        var names = monthNames(), W = 640, H = 250, L = 46, R = 14, T = 14, B = 220, max = niceMax(Math.max.apply(null, v)), slot = (W - L - R) / 12, bw = Math.min(30, slot * 0.6), gid = id('o'), out = '<defs>' + grad(gid, col(0), deep(0)) + '</defs>' + yAxis(L, W - R, T, B, max, 4), rows = [['', '']];
        var click = CFG.powerbi && d && d.click ? String(d.click) : '', ids = arr(d && d.ids), sel = d && d.sel !== undefined && d.sel !== null ? parseInt(d.sel, 10) : -1;
        v.forEach(function (x, i) {
            var cx = L + slot * i + slot / 2, h = (B - T) * x / max;
            var cid = click && ids[i] ? ' data-dch-param="' + esc(click) + '" data-dch-id="' + esc(ids[i]) + '" role="button"' : '';
            rows.push([names[i], fmt(x)]);
            out += '<g class="dch-col' + (cid ? ' dch-clk' : '') + (i === sel ? ' dch-on' : '') + '" tabindex="0"' + cid + tip(names[i], [fmt(x)]) + '><rect class="dch-hit" x="' + r1(cx - slot / 2) + '" y="' + T + '" width="' + r1(slot) + '" height="' + (B - T) + '" style="fill:transparent"/>' +
                (h > 0 ? '<rect class="dch-bar" x="' + r1(cx - bw / 2) + '" y="' + r1(B - h) + '" width="' + r1(bw) + '" height="' + r1(h) + '" rx="6" style="fill:url(#' + gid + ')"/>' : '') +
                '<text x="' + r1(cx) + '" y="240" text-anchor="middle">' + esc(names[i]) + '</text></g>';
        });
        return { html: open(W, H, 'Monthly bars') + out + '</svg>', rows: rows };
    }

    /* ------------------------------------------------------------ 12. half-circle wheel of phases ------------------------------------------------------------ */
    function wheel(d) {
        var ph = limit(arr(d && d.phases), 10);
        if (!ph.length) { return { empty: true }; }
        var n = ph.length, W = 320, H = 200, cx = 160, cy = 160, R0 = 58, R1 = 112, gap = 2, span = 180 / n, out = '', rows = [['', '']], done = 0;
        ph.forEach(function (p, i) {
            var label = String((p && p.label) || ''), isDone = p && (p.done === true || p.done === 1 || p.done === '1' || pos(p && p.value) >= 100);
            if (isDone) { done++; }
            var a0 = -90 + span * i + gap / 2, a1 = -90 + span * (i + 1) - gap / 2;
            rows.push([label, isDone ? 'Done' : (p && p.value !== undefined ? fmt(p.value) + '%' : 'Open')]);
            out += '<path class="dch-bar" d="' + slice(cx, cy, R0, R1, a0, a1) + '" style="fill:' + (isDone ? col(i) : 'var(--ch-track)') + '" tabindex="0"' + tip(label, [isDone ? 'Done' : (p && p.value !== undefined ? fmt(p.value) + '%' : 'Open')]) + '/>';
        });
        out += '<text class="t-main" x="' + cx + '" y="' + (cy - 6) + '" text-anchor="middle" style="font-size:24px">' + done + '/' + n + '</text><text x="' + cx + '" y="' + (cy + 12) + '" text-anchor="middle">' + esc(CFG.labels.done || 'done') + '</text>';
        return { html: open(W, H, 'Wheel of phases') + out + '</svg><ul class="dch-legend">' + ph.map(function (p, i) { return '<li><i style="background:' + col(i) + '"></i>' + esc(short((p && p.label) || '', 24)) + '</li>'; }).join('') + '</ul>', rows: rows };
    }


    /* ------------------------------------------------------------ 8.9 more chart types ------------------------------------------------------------ */

    /** Steps that narrow, each against the largest and against the step before. */
    function funnel(d) {
        var steps = limit(arr(d && d.steps), 8).map(function (s) { return { label: String((s && s.label) || ''), value: pos(s && s.value) }; });
        var first = 0;
        steps.forEach(function (s) { if (s.value > first) { first = s.value; } });
        if (!steps.length || !(first > 0)) { return { empty: true }; }
        var W = 640, rowH = 44, H = steps.length * rowH + 12, L = 130, R = 130, bw = W - L - R, rows = [['', 'Count', '% of largest', '% of previous step']], out = '', defs = '';
        steps.forEach(function (s, i) {
            var p = s.value / first, w = Math.max(4, bw * p), x = L + (bw - w) / 2, y = 6 + i * rowH, gid = id('f');
            var prev = i > 0 && steps[i - 1].value > 0 ? s.value / steps[i - 1].value * 100 : null;
            defs += grad(gid, col(i), deep(i), false);
            rows.push([s.label, fmt(s.value), fmt(p * 100) + '%', prev === null ? '' : fmt(prev) + '%']);
            out += '<g class="dch-col" tabindex="0"' + tip(s.label, [fmt(s.value), fmt(p * 100) + '% of the largest'].concat(prev === null ? [] : [fmt(prev) + '% of the step before'])) + '>' +
                '<text x="' + (L - 8) + '" y="' + (y + 22) + '" text-anchor="end" style="fill:var(--ch-text)">' + esc(short(s.label, 18)) + '</text>' +
                '<rect class="dch-bar" x="' + r1(x) + '" y="' + y + '" width="' + r1(w) + '" height="34" rx="4" style="fill:url(#' + gid + ')"/>' +
                '<text x="' + (W - R + 8) + '" y="' + (y + 22) + '">' + esc(fmt(s.value)) + (prev === null ? '' : ' (' + esc(fmt(prev)) + '%)') + '</text></g>';
        });
        return { html: open(W, H, 'Funnel') + '<defs>' + defs + '</defs>' + out + '</svg>', rows: rows };
    }

    /** Steps that add and take away, ending in a total. Gains and losses carry a sign as well as a colour. */
    function waterfall(d) {
        var items = limit(arr(d && d.items), 12).map(function (x) { return { label: String((x && x.label) || ''), value: num(x && x.value) }; });
        if (!items.length) { return { empty: true }; }
        var run = 0, bars = [], lo = 0, hi = 0, rows = [['', 'Change', 'Running total']];
        items.forEach(function (it) {
            var a = run, b = run + it.value;
            run = b;
            bars.push({ label: it.label, from: a, to: b, v: it.value, total: false });
            lo = Math.min(lo, a, b);
            hi = Math.max(hi, a, b);
        });
        if (d && d.total) {
            bars.push({ label: String(d.total), from: 0, to: run, v: run, total: true });
            lo = Math.min(lo, run);
            hi = Math.max(hi, run);
        }
        if (!(hi - lo > 0)) { return { empty: true }; }
        var W = 640, H = 290, L = 52, R = 12, T = 26, B = 46, pw = W - L - R, ph = H - T - B, n = bars.length, slot = pw / n, bw = Math.min(60, slot * 0.64), out = '';
        function y(v) { return T + ph * (hi - v) / (hi - lo); }
        out += '<line class="grid" x1="' + L + '" x2="' + (W - R) + '" y1="' + r1(y(0)) + '" y2="' + r1(y(0)) + '"/>' +
            '<text x="' + (L - 6) + '" y="' + r1(y(0) + 4) + '" text-anchor="end">0</text>';
        if (hi > 0) { out += '<text x="' + (L - 6) + '" y="' + (T + 4) + '" text-anchor="end">' + esc(fmt(hi)) + '</text>'; }
        if (lo < 0) { out += '<text x="' + (L - 6) + '" y="' + (T + ph + 4) + '" text-anchor="end">' + esc(fmt(lo)) + '</text>'; }
        bars.forEach(function (b, i) {
            var x = L + slot * i + (slot - bw) / 2, top = y(Math.max(b.from, b.to)), h = Math.max(2, Math.abs(y(b.from) - y(b.to)));
            var fill = b.total ? col(0) : (b.v >= 0 ? 'var(--ok, var(--ch-5))' : 'var(--danger, var(--ch-3))');
            var sign = b.total ? '' : (b.v > 0 ? '+' : '');
            rows.push([b.label, b.total ? '' : sign + fmt(b.v), fmt(b.to)]);
            out += '<g class="dch-col" tabindex="0"' + tip(b.label, [b.total ? fmt(b.v) : sign + fmt(b.v), 'Running total ' + fmt(b.to)]) + '>' +
                '<rect class="dch-bar" x="' + r1(x) + '" y="' + r1(top) + '" width="' + r1(bw) + '" height="' + r1(h) + '" rx="3" style="fill:' + fill + '"/>' +
                '<text x="' + r1(x + bw / 2) + '" y="' + r1(Math.max(T - 6, top - 5)) + '" text-anchor="middle" class="t-main">' + esc(sign + fmt(b.v)) + '</text>' +
                '<text x="' + r1(x + bw / 2) + '" y="' + (H - B + 18) + '" text-anchor="middle">' + esc(short(b.label, 11)) + '</text></g>';
            if (i < n - 1) {
                out += '<line class="grid" x1="' + r1(x + bw) + '" x2="' + r1(L + slot * (i + 1) + (slot - bw) / 2) + '" y1="' + r1(y(b.to)) + '" y2="' + r1(y(b.to)) + '"/>';
            }
        });
        return { html: open(W, H, 'Waterfall') + out + '</svg>', rows: rows };
    }

    /** A figure as a bar against a target tick. */
    function bullet(d) {
        var items = limit(arr(d && d.items), 8).map(function (x) {
            var v = pos(x && x.value), t = pos(x && x.target), m = pos(x && x.max) || Math.max(v, t) * 1.15;
            return { label: String((x && x.label) || ''), v: v, t: t, m: m };
        }).filter(function (x) { return x.m > 0; });
        if (!items.length) { return { empty: true }; }
        var W = 640, rowH = 46, H = items.length * rowH + 12, L = 150, R = 130, bw = W - L - R, rows = [['', 'Value', 'Target']], out = '', defs = '';
        items.forEach(function (it, i) {
            var y = 6 + i * rowH, gid = id('b'), vw = Math.max(0, Math.min(1, it.v / it.m)) * bw, tx = L + Math.min(1, it.t / it.m) * bw, met = it.t > 0 && it.v >= it.t;
            defs += grad(gid, col(i), deep(i), false);
            rows.push([it.label, fmt(it.v), it.t > 0 ? fmt(it.t) : '']);
            out += '<g class="dch-col" tabindex="0"' + tip(it.label, [fmt(it.v)].concat(it.t > 0 ? ['Target ' + fmt(it.t), met ? 'Target reached' : 'Below target'] : [])) + '>' +
                '<text x="' + (L - 8) + '" y="' + (y + 20) + '" text-anchor="end" style="fill:var(--ch-text)">' + esc(short(it.label, 20)) + '</text>' +
                '<rect class="track" x="' + L + '" y="' + (y + 8) + '" width="' + bw + '" height="16" rx="3"/>' +
                (vw > 0 ? '<rect class="dch-bar" x="' + L + '" y="' + (y + 11) + '" width="' + r1(vw) + '" height="10" rx="2" style="fill:url(#' + gid + ')"/>' : '') +
                (it.t > 0 ? '<line x1="' + r1(tx) + '" x2="' + r1(tx) + '" y1="' + (y + 2) + '" y2="' + (y + 30) + '" style="stroke:var(--ch-text);stroke-width:3"/>' : '') +
                '<text x="' + (W - R + 8) + '" y="' + (y + 20) + '">' + esc(fmt(it.v)) + (it.t > 0 ? ' / ' + esc(fmt(it.t)) + (met ? ' \u2713' : '') : '') + '</text></g>';
        });
        return { html: open(W, H, 'Bullet bars against targets') + '<defs>' + defs + '</defs>' + out + '</svg>', rows: rows };
    }

    /** A grid where a stronger colour means a larger number. The numbers are in each cell tip and in the list below. */
    function heatmap(d) {
        var rl = limit(arr(d && d.rows).map(function (x) { return String(x === null || x === undefined ? '' : x); }), 31);
        var cl = limit(arr(d && d.cols).map(function (x) { return String(x === null || x === undefined ? '' : x); }), 24);
        var vals = arr(d && d.values);
        if (!rl.length || !cl.length) { return { empty: true }; }
        var mx = pos(d && d.max), cells = [];
        rl.forEach(function (_, r) {
            var line = arr(vals[r]);
            cells.push(cl.map(function (_c, c) { var v = line[c]; return v === null || v === undefined || v === '' ? null : pos(v); }));
        });
        if (!(mx > 0)) { cells.forEach(function (line) { line.forEach(function (v) { if (v !== null && v > mx) { mx = v; } }); }); }
        if (!(mx > 0)) { return { empty: true }; }
        var W = 640, L = 96, T = 24, cw = (W - L - 8) / cl.length, chh = Math.min(30, Math.max(14, 300 / rl.length)), H = T + rl.length * chh + 30, out = '', rows = [[''].concat(cl)];
        cl.forEach(function (c, i) { out += '<text x="' + r1(L + cw * i + cw / 2) + '" y="' + (T - 8) + '" text-anchor="middle">' + esc(short(c, 6)) + '</text>'; });
        rl.forEach(function (r, ri) {
            var y = T + ri * chh, row = [r];
            out += '<text x="' + (L - 8) + '" y="' + r1(y + chh / 2 + 4) + '" text-anchor="end">' + esc(short(r, 13)) + '</text>';
            cl.forEach(function (c, ci) {
                var v = cells[ri][ci];
                row.push(v === null ? '' : fmt(v));
                if (v === null) { return; }
                var p = Math.min(1, v / mx);
                out += '<rect class="dch-bar edge" tabindex="0" x="' + r1(L + cw * ci) + '" y="' + r1(y) + '" width="' + r1(cw) + '" height="' + r1(chh) + '" style="fill:var(--ch-1);fill-opacity:' + r1(0.1 + 0.9 * p) + '"' + tip(r + ' / ' + c, [fmt(v)]) + '/>';
            });
            rows.push(row);
        });
        var ly = H - 18;
        out += '<text x="' + L + '" y="' + (ly + 10) + '">Low</text>';
        for (var k = 0; k < 5; k++) { out += '<rect x="' + (L + 34 + k * 18) + '" y="' + ly + '" width="16" height="12" style="fill:var(--ch-1);fill-opacity:' + r1(0.1 + 0.9 * k / 4) + '"/>'; }
        out += '<text x="' + (L + 34 + 5 * 18 + 6) + '" y="' + (ly + 10) + '">High (' + esc(fmt(mx)) + ')</text>';
        return { html: open(W, H, 'Heat map') + out + '</svg>', rows: rows };
    }

    function toneOf(v, c) {
        if (!c || c.good === undefined || c.good === null || c.bad === undefined || c.bad === null) { return ''; }
        var g = num(c.good), b = num(c.bad);
        if (c.dir === 'low') { return v <= g ? 'good' : (v > b ? 'bad' : 'warn'); }
        return v >= g ? 'good' : (v < b ? 'bad' : 'warn');
    }
    var MARK = { good: '\u25B2', warn: '\u25CF', bad: '\u25BC' };

    /** A table. A column may be shaded as data bars, or coloured good / watch / low by thresholds; a mark and a hidden word go with each colour. */
    function table(d) {
        var cols = limit(arr(d && d.columns), 12), data = limit(arr(d && d.rows), Math.min(100, CFG.maxPoints));
        if (!cols.length || !data.length) { return { empty: true }; }
        var mx = cols.map(function (c, i) {
            var m = 0;
            if (c && c.kind === 'bar') { data.forEach(function (r) { var x = arr(r)[i]; var v = x && typeof x === 'object' ? x.v : x; if (pos(v) > m) { m = pos(v); } }); }
            return m;
        });
        var rows = [cols.map(function (c) { return String((c && c.label) || ''); })];
        var h = '<div class="dch-tbl"><table class="dch-t"><thead><tr>' + cols.map(function (c) { return '<th class="' + (c && c.align === 'end' ? 'e' : '') + '" scope="col">' + esc((c && c.label) || '') + '</th>'; }).join('') + '</tr></thead><tbody>';
        data.forEach(function (r) {
            var line = arr(r), csv = [];
            h += '<tr>';
            cols.forEach(function (c, i) {
                var x = line[i], v = x && typeof x === 'object' ? x.v : x, tone = x && typeof x === 'object' && x.tone ? String(x.tone) : '';
                var isNum = typeof v === 'number' || (v !== '' && v !== null && isFinite(parseFloat(v)) && String(parseFloat(v)) === String(v).trim());
                if (!tone && isNum && c) { tone = toneOf(num(v), c); }
                if (tone !== 'good' && tone !== 'warn' && tone !== 'bad') { tone = ''; }
                var shown = isNum ? fmt(v) : String(v === null || v === undefined ? '' : v);
                csv.push(shown);
                var inner = esc(shown);
                if (c && c.kind === 'bar' && mx[i] > 0 && isNum) { inner = '<span class="bar" style="width:' + r1(Math.min(100, pos(v) / mx[i] * 100)) + '%"></span><span class="bv">' + inner + '</span>'; }
                if (tone) { inner = '<span class="tm" aria-hidden="true">' + MARK[tone] + '</span> ' + inner + '<span class="sr"> (' + esc(tone === 'good' ? TXT.good : tone === 'warn' ? TXT.watch : TXT.low) + ')</span>'; }
                h += '<td class="' + (isNum || (c && c.align === 'end') ? 'e ' : '') + (tone ? 'tone-' + tone : '') + (c && c.kind === 'bar' ? ' hasbar' : '') + '">' + inner + '</td>';
            });
            h += '</tr>';
            rows.push(csv);
        });
        return { html: h + '</tbody></table></div>', rows: rows, noNums: true };
    }

    /** Rows by columns with the numbers shown, shaded by size, with totals. */
    function matrix(d) {
        var cl = limit(arr(d && d.cols).map(function (x) { return String(x === null || x === undefined ? '' : x); }), 12);
        var data = limit(arr(d && d.rows), 20).map(function (r) {
            var v = arr(r && r.values).slice(0, cl.length).map(num);
            while (v.length < cl.length) { v.push(0); }
            return { label: String((r && r.label) || ''), v: v };
        });
        if (!cl.length || !data.length) { return { empty: true }; }
        var mx = 0, colT = cl.map(function () { return 0; }), grand = 0, totals = !(d && d.totals === false);
        data.forEach(function (r) { r.t = 0; r.v.forEach(function (v, i) { if (v > mx) { mx = v; } r.t += v; colT[i] += v; }); grand += r.t; });
        if (!(mx > 0)) { return { empty: true }; }
        var rows = [[String((d && d.rowsLabel) || '')].concat(cl).concat(totals ? ['Total'] : [])];
        var h = '<div class="dch-tbl"><table class="dch-t dch-m"><thead><tr><th scope="col">' + esc((d && d.rowsLabel) || '') + '</th>' + cl.map(function (c) { return '<th class="e" scope="col">' + esc(short(c, 14)) + '</th>'; }).join('') + (totals ? '<th class="e" scope="col">Total</th>' : '') + '</tr></thead><tbody>';
        data.forEach(function (r) {
            h += '<tr><th scope="row">' + esc(short(r.label, 24)) + '</th>';
            r.v.forEach(function (v) {
                var p = Math.round(8 + 52 * Math.max(0, v) / mx);
                h += '<td class="e" style="background:color-mix(in srgb, var(--ch-1) ' + p + '%, var(--dash-card))">' + esc(fmt(v)) + '</td>';
            });
            h += (totals ? '<td class="e tot">' + esc(fmt(r.t)) + '</td>' : '') + '</tr>';
            rows.push([r.label].concat(r.v.map(fmt)).concat(totals ? [fmt(r.t)] : []));
        });
        if (totals) {
            h += '<tr class="tot"><th scope="row">Total</th>' + colT.map(function (v) { return '<td class="e tot">' + esc(fmt(v)) + '</td>'; }).join('') + '<td class="e tot">' + esc(fmt(grand)) + '</td></tr>';
            rows.push(['Total'].concat(colT.map(fmt)).concat([fmt(grand)]));
        }
        return { html: h + '</tbody></table></div>', rows: rows, noNums: true };
    }

    var RENDER = { area: area, mirror: mirror, tubes: tubes, rings: rings, hbars: hbars, donut: donut, gauge: gauge, radar: radar, barline: barline, mountains: mountains, monthbars: monthbars, wheel: wheel, funnel: funnel, waterfall: waterfall, bullet: bullet, heatmap: heatmap, table: table, matrix: matrix };
    var OPTION_OF = { wheel: 'tabs' };   // tabs and wheel are one switch in Settings

    function allowed(type) {
        var key = OPTION_OF[type] || type;
        return CFG.types[key] !== false;
    }

    /* ------------------------------------------------------------ cards, states, tooltip, export ------------------------------------------------------------ */

    function numsTable(rows) {
        if (!rows || rows.length < 2) { return ''; }
        var h = '<details class="dch-nums"><summary>' + esc(TXT.nums) + '</summary><div class="tw"><table><thead><tr>' + rows[0].map(function (c) { return '<th>' + esc(c) + '</th>'; }).join('') + '</tr></thead><tbody>';
        rows.slice(1).forEach(function (r) { h += '<tr>' + r.map(function (c) { return '<td>' + esc(c) + '</td>'; }).join('') + '</tr>'; });
        return h + '</tbody></table></div></details>';
    }

    /** Draws one chart into a box. Never throws: a bad chart becomes a message box. */
    function draw(box, type, data) {
        var res;
        try {
            if (!allowed(type)) { box.innerHTML = '<div class="dch-empty">' + esc(TXT.off) + '</div>'; box._rows = null; return; }
            if (type === 'tabs') { return drawTabs(box, data); }
            if (!RENDER[type]) { box.innerHTML = '<div class="dch-error">Unknown chart type: ' + esc(type) + '</div>'; return; }
            res = RENDER[type](data || {});
        } catch (e) {
            box.innerHTML = '<div class="dch-error">' + esc(TXT.error) + '</div>';
            box._rows = null;
            return;
        }
        if (!res || res.empty) {
            box.innerHTML = '<div class="dch-empty">' + esc(TXT.empty) + '</div>';
            box._rows = null;
            return;
        }
        box._rows = res.rows || null;
        box.innerHTML = res.html + (res.noNums ? '' : numsTable(res.rows));
    }

    function drawTabs(box, data) {
        var tabs = arr(data && data.tabs).slice(0, 6).filter(function (t) { return t && RENDER[t.chart]; });
        if (!tabs.length) { box.innerHTML = '<div class="dch-empty">' + esc(TXT.empty) + '</div>'; box._rows = null; return; }
        var tid = id('tb');
        box.innerHTML = '<div class="dch-tabs" role="tablist">' + tabs.map(function (t, i) {
            return '<button type="button" class="dch-tab" role="tab" aria-selected="' + (i === 0) + '" data-i="' + i + '" id="' + tid + '-' + i + '">' + esc(short(t.label, 22)) + '</button>';
        }).join('') + '</div><div class="dch-tabbody" role="tabpanel"></div>';
        var body = box.querySelector('.dch-tabbody');
        function show(i) {
            [].forEach.call(box.querySelectorAll('.dch-tab'), function (b, k) { b.setAttribute('aria-selected', String(k === i)); });
            draw(body, tabs[i].chart, tabs[i].data);
            box._rows = body._rows;
        }
        box.querySelector('.dch-tabs').addEventListener('click', function (e) {
            var b = e.target.closest ? e.target.closest('.dch-tab') : null;
            if (b) { show(parseInt(b.getAttribute('data-i'), 10) || 0); }
        });
        show(0);
    }

    function card(spec, onRetry) {
        var el = document.createElement('section');
        var size = spec.size === 'l' || spec.size === 'xl' ? ' s-' + spec.size : '';
        el.className = 'dch-card dch-fade' + size;
        el.setAttribute('data-chart-id', String(spec.id || ''));
        if (spec.type === 'table' || spec.type === 'matrix') { el.classList.add('dch-tblcard'); }
        el.style.setProperty('--cc', col(spec._i || 0));
        el.innerHTML = '<div class="dch-cardhead"><div><h3>' + esc(spec.title || '') + '</h3>' + (spec.sub ? '<p class="c-sub">' + esc(spec.sub) + '</p>' : '') + '</div>' +
            '<div class="dch-cardbtns">' + (CFG.powerbi ? '<button type="button" data-act="full">' + esc(TXT.full) + '</button>' : '') + (CFG.export ? '<button type="button" data-act="png">PNG</button><button type="button" data-act="svg">SVG</button><button type="button" data-act="csv">CSV</button>' : '') + '<button type="button" data-act="print">Print</button></div></div><div class="dch-body"></div>';
        var box = el.querySelector('.dch-body');
        if (spec.error) {
            box.innerHTML = '<div class="dch-error"><span>' + esc(spec.error) + '</span><button type="button" class="dch-btn" data-act="retry">' + esc(TXT.retry) + '</button></div>';
        } else {
            draw(box, spec.type, spec.data);
        }
        el.addEventListener('click', function (e) {
            var b = e.target.closest ? e.target.closest('[data-act]') : null;
            if (!b) { return; }
            var act = b.getAttribute('data-act');
            if (act === 'retry' && onRetry) { onRetry(); }
            if (act === 'png') { exportPng(el, spec.title); }
            if (act === 'svg') { exportSvg(el, spec.title); }
            if (act === 'csv') { exportCsv(box._rows, spec.title); }
            if (act === 'print') { printOne(el); }
            if (act === 'full') { toggleFull(el, b); }
        });
        return el;
    }

    /** Full screen for one chart card: the browser's full screen when it is there, else a page-filling card. Escape closes it. */
    function toggleFull(el, btn) {
        var on = !el.classList.contains('dch-full');
        el.classList.toggle('dch-full', on);
        document.documentElement.classList.toggle('dch-hasfull', on);
        if (btn) { btn.textContent = on ? TXT.close : TXT.full; }
        try {
            if (on && el.requestFullscreen) { el.requestFullscreen().catch(function () { /* the page-filling card is enough */ }); }
            if (!on && document.fullscreenElement && document.exitFullscreen) { document.exitFullscreen(); }
        } catch (e) { /* ignore */ }
    }
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') { return; }
        var f = document.querySelector('.dch-card.dch-full');
        if (f) { toggleFull(f, f.querySelector('[data-act="full"]')); }
    });

    function fileName(t, ext) {
        return String(t || 'chart').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') + '.' + ext;
    }
    function save(blob, name) {
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = name;
        document.body.appendChild(a);
        a.click();
        setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
    }
    var STYLE_PROPS = ['fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'stroke-dasharray', 'stop-color', 'fill-opacity', 'font-size', 'font-family', 'font-weight', 'text-anchor', 'display'];
    /** A copy of the SVG with the colours the theme gives at this moment written into it, so a file looks the same outside the page. */
    function standalone(svg) {
        var clone = svg.cloneNode(true), a = svg.querySelectorAll('*'), b = clone.querySelectorAll('*');
        for (var i = 0; i < a.length; i++) {
            var cs = getComputedStyle(a[i]), s = '';
            for (var k = 0; k < STYLE_PROPS.length; k++) {
                var v = cs.getPropertyValue(STYLE_PROPS[k]);
                if (v && !(STYLE_PROPS[k] === 'fill' && String(b[i].getAttribute('style') || '').indexOf('fill:url') > -1)) { s += STYLE_PROPS[k] + ':' + v + ';'; }
            }
            if (String(b[i].getAttribute('style') || '').indexOf('fill:url') > -1) { s += 'fill:' + (b[i].getAttribute('style').match(/fill:\s*(url\([^)]*\))/) || [0, 'none'])[1] + ';'; }
            b[i].setAttribute('style', s);
            b[i].removeAttribute('class');
        }
        var vb = (svg.getAttribute('viewBox') || '0 0 640 260').split(' ');
        clone.setAttribute('width', vb[2]);
        clone.setAttribute('height', vb[3]);
        var bg = document.createElementNS('http://www.w3.org/2000/svg', 'rect');
        bg.setAttribute('width', vb[2]);
        bg.setAttribute('height', vb[3]);
        bg.setAttribute('style', 'fill:' + getComputedStyle(svg.closest('.dch-card') || document.body).backgroundColor);
        clone.insertBefore(bg, clone.firstChild);
        return new XMLSerializer().serializeToString(clone);
    }
    function exportSvg(el, title) {
        var svg = el.querySelector('svg.dch-svg');
        if (!svg) { return; }
        save(new Blob([standalone(svg)], { type: 'image/svg+xml' }), fileName(title, 'svg'));
    }
    function exportPng(el, title) {
        var svg = el.querySelector('svg.dch-svg');
        if (!svg) { return; }
        var vb = (svg.getAttribute('viewBox') || '0 0 640 260').split(' '), w = num(vb[2]) || 640, h = num(vb[3]) || 260;
        var img = new Image();
        img.onload = function () {
            var c = document.createElement('canvas');
            c.width = w * 2;
            c.height = h * 2;
            var g = c.getContext('2d');
            g.scale(2, 2);
            g.drawImage(img, 0, 0, w, h);
            c.toBlob(function (b) { if (b) { save(b, fileName(title, 'png')); } }, 'image/png');
        };
        img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(standalone(svg));
    }
    function exportCsv(rows, title) {
        if (!rows) { return; }
        var t = rows.map(function (r) { return r.map(function (c) { c = String(c); return /[",\n;]/.test(c) ? '"' + c.replace(/"/g, '""') + '"' : c; }).join(','); }).join('\r\n');
        save(new Blob(['﻿' + t], { type: 'text/csv;charset=utf-8' }), fileName(title, 'csv'));
    }

    /* printing: 'charts' = charts only, 'all' = charts with text and tables, 'text' = page without charts, 'one' = one chart */
    var printing = false;
    function printMode(mode, cardEl) {
        if (printing) { return; }
        printing = true;
        var root = document.documentElement;
        root.setAttribute('data-print', mode);
        if (cardEl) { cardEl.classList.add('dch-printing'); }
        var done = function () {
            root.removeAttribute('data-print');
            if (cardEl) { cardEl.classList.remove('dch-printing'); }
            window.removeEventListener('afterprint', done);
            printing = false;
        };
        window.addEventListener('afterprint', done);
        setTimeout(function () { window.print(); if (!('onafterprint' in window)) { done(); } }, 50);
    }
    function printOne(el) { printMode('one', el); }

    /* the tooltip: one box for the whole page, works with the mouse, touch and the keyboard */
    var tipEl = null;
    function tipBox() {
        if (!tipEl) {
            tipEl = document.createElement('div');
            tipEl.className = 'dch-tip';
            tipEl.setAttribute('role', 'tooltip');
            document.body.appendChild(tipEl);
        }
        return tipEl;
    }
    function showTip(target, x, y) {
        var t = target.getAttribute('data-tip');
        if (!t) { return; }
        var parts = t.split('\n'), box = tipBox();
        box.innerHTML = '<b>' + esc(parts[0]) + '</b>' + parts.slice(1).map(esc).join('<br>');
        box.style.display = 'block';
        var w = box.offsetWidth, h = box.offsetHeight, nx = x + 14, ny = y + 14;
        if (nx + w > window.innerWidth - 8) { nx = Math.max(8, x - w - 14); }
        if (ny + h > window.innerHeight - 8) { ny = Math.max(8, y - h - 14); }
        box.style.left = nx + 'px';
        box.style.top = ny + 'px';
    }
    function hideTip() {
        if (tipEl) { tipEl.style.display = 'none'; }
    }
    document.addEventListener('mousemove', function (e) {
        var t = e.target.closest ? e.target.closest('.dch-body [data-tip]') : null;
        if (t) { showTip(t, e.clientX, e.clientY); } else { hideTip(); }
    });
    document.addEventListener('focusin', function (e) {
        var t = e.target.closest ? e.target.closest('.dch-body [data-tip]') : null;
        if (t && t.getBoundingClientRect) {
            var r = t.getBoundingClientRect();
            showTip(t, r.left + r.width / 2, r.top + 10);
        }
    });
    document.addEventListener('focusout', hideTip);
    document.addEventListener('touchstart', function (e) {
        var t = e.target.closest ? e.target.closest('.dch-body [data-tip]') : null;
        if (t && e.touches && e.touches[0]) { showTip(t, e.touches[0].clientX, e.touches[0].clientY); } else { hideTip(); }
    }, { passive: true });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { hideTip(); } });

    /* ------------------------------------------------------------ dashboards ------------------------------------------------------------ */

    /** A small line of the last values, drawn with the theme colour only. */
    function sparkSvg(list, i) {
        var v = arr(list).map(num).filter(function (x) { return isFinite(x); }).slice(-60);
        if (v.length < 2) { return ''; }
        var mn = Math.min.apply(null, v), mx = Math.max.apply(null, v), rg = mx - mn || 1, W = 120, H = 30, pts = v.map(function (x, k) {
            return r1(2 + (W - 4) * k / (v.length - 1)) + ',' + r1(H - 3 - (H - 6) * (x - mn) / rg);
        });
        var last = pts[pts.length - 1].split(',');
        return '<svg class="k-spark" viewBox="0 0 ' + W + ' ' + H + '" aria-hidden="true" focusable="false"><polyline points="' + pts.join(' ') + '" fill="none" style="stroke:' + col(i) + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>' +
            '<circle cx="' + last[0] + '" cy="' + last[1] + '" r="3" style="fill:' + col(i) + '"/></svg>';
    }

    function kpiHtml(k, i) {
        var h = '<div class="dch-kpi dch-fade" style="--kc:' + col(i) + '"><div class="k-label">' + esc(k && k.label) + '</div><div class="k-value">' + esc(k && k.value) + '</div>';
        if (CFG.powerbi && k && k.change && k.change.text) {
            var dir = k.change.dir === 'up' ? '\u25B2' : (k.change.dir === 'down' ? '\u25BC' : '\u25AC');
            h += '<div class="k-change ' + (k.change.good === true ? 'good' : (k.change.good === false ? 'bad' : 'flat')) + '"><span aria-hidden="true">' + dir + '</span> ' + esc(k.change.text) + '</div>';
        }
        if (k && k.hint) { h += '<div class="k-hint">' + esc(k.hint) + '</div>'; }
        if (CFG.powerbi && k && k.target && isFinite(num(k.target.pct))) {
            var pc = Math.max(0, Math.min(100, num(k.target.pct)));
            h += '<div class="k-target" role="img" aria-label="' + esc(k.target.label || TXT.target) + ': ' + fmt(pc) + '%"><div class="k-track"><div class="k-fill" style="width:' + r1(pc) + '%"></div></div><span>' + esc(k.target.label || TXT.target) + '</span></div>';
        }
        if (CFG.powerbi && k && k.spark) { h += sparkSvg(k.spark, i); }
        return h + '</div>';
    }

    /** Slicers (choose a period...) and the chips of the filters that are on. */
    /** Saved views: a name and the slicer and click choices, kept in this browser only (Settings can switch it off). */
    function viewsKey(url) { return 'dch-views:' + url; }
    function viewsLoad(url) {
        var out = [];
        try {
            arr(JSON.parse(localStorage.getItem(viewsKey(url)) || '[]')).forEach(function (v) {
                if (!v || typeof v.name !== 'string' || !v.q || typeof v.q !== 'object') { return; }
                var q = {};
                Object.keys(v.q).slice(0, 8).forEach(function (k) { if (/^[a-z0-9_]{1,20}$/.test(k) && /^[A-Za-z0-9_-]{0,40}$/.test(String(v.q[k]))) { q[k] = String(v.q[k]); } });
                out.push({ name: v.name.slice(0, 30), q: q });
            });
        } catch (e) { out = []; }
        return out.slice(0, 10);
    }
    function viewsStore(url, list) {
        try { localStorage.setItem(viewsKey(url), JSON.stringify(list.slice(0, 10))); } catch (e) { /* storage may be blocked */ }
    }
    function viewsHtml(url, sel) {
        if (!CFG.savedViews || !CFG.powerbi || !url) { return ''; }
        var list = viewsLoad(url);
        return '<div class="dch-views"><span class="dch-slabel">' + esc(TXT.views) + '</span><select data-dch-view aria-label="' + esc(TXT.views) + '"><option value="">' + esc(TXT.pickView) + '</option>' +
            list.map(function (v, i) { return '<option value="' + i + '"' + (sel === i ? ' selected' : '') + '>' + esc(v.name) + '</option>'; }).join('') + '</select>' +
            '<button type="button" class="dch-btn" data-dch-vdel>' + esc(TXT.delView) + '</button>' +
            '<input type="text" maxlength="30" data-dch-vname placeholder="' + esc(TXT.viewName) + '" aria-label="' + esc(TXT.viewName) + '">' +
            '<button type="button" class="dch-btn" data-dch-vsave>' + esc(TXT.saveView) + '</button></div>';
    }

    function slicersHtml(json) {
        var sl = arr(json && json.slicers), fl = arr(json && json.filters);
        if (!sl.length && !fl.length) { return ''; }
        var h = '<div class="dch-slicers">';
        sl.forEach(function (s) {
            h += '<div class="dch-seg" role="group" aria-label="' + esc(s.label) + '"><span class="dch-slabel">' + esc(s.label) + '</span>' +
                arr(s.options).map(function (o) { return '<button type="button" class="dch-btn" data-dch-slice="' + esc(s.param) + '" data-dch-val="' + esc(o.id) + '" aria-pressed="' + String(String(o.id) === String(s.value)) + '">' + esc(o.label) + '</button>'; }).join('') + '</div>';
        });
        if (fl.length) {
            h += '<div class="dch-chips">' + fl.map(function (f) { return '<span class="dch-chip">' + esc(f.label) + ': <strong>' + esc(f.value) + '</strong> <button type="button" data-dch-drop="' + esc(f.param) + '" aria-label="Remove filter">&times;</button></span>'; }).join('') +
                '<button type="button" class="dch-btn" data-dch-clear>' + esc(TXT.clear) + '</button></div>';
        }
        return h + '</div>';
    }

    /** Builds the figure tiles and the chart cards of one dashboard JSON into a container. */
    function paint(root, json, reload) {
        root.innerHTML = '';
        var asof = json && json.asOf ? '<span class="dch-asof">' + esc(TXT.asof) + ' ' + esc(json.asOf) + '</span>' : '';
        var holder = document.querySelector('[data-dch-asof]');
        if (holder) { holder.innerHTML = asof + (json && json.currency ? ' <span class="dch-asof">(' + esc(json.currency) + ')</span>' : ''); }
        if (CFG.powerbi) {
            var sh = slicersHtml(json);
            if (sh) { var sb = document.createElement('div'); sb.innerHTML = sh; root.appendChild(sb.firstChild); }
            var vh = viewsHtml(root._dch && root._dch.url, root._dch ? root._dch.view : null);
            if (vh) { var vb = document.createElement('div'); vb.innerHTML = vh; root.appendChild(vb.firstChild); }
        }
        var kpis = arr(json && json.kpis);
        if (kpis.length) {
            var k = document.createElement('div');
            k.className = 'dch-kpis dch-band';
            k.innerHTML = kpis.map(kpiHtml).join('');
            root.appendChild(k);
        }
        var grid = document.createElement('div');
        grid.className = 'dch-grid dch-band';
        arr(json && json.charts).forEach(function (c, i) {
            c._i = i;
            grid.appendChild(card(c, reload));
        });
        if (!grid.children.length) {
            grid.innerHTML = '<div class="dch-empty" style="grid-column:1/-1">' + esc(TXT.empty) + '</div>';
        }
        root.appendChild(grid);
    }

    /** Loads a dashboard from a JSON address with loading, error (Try again), a 20 second limit and the last loaded figures kept for offline use.
     *  Slicer and click filters are kept in root._dch.q and sent to the server as address parameters; the server does the filtering. */
    function dashboard(root, url) {
        var st = root._dch = root._dch || { q: {} };
        st.url = url;
        function full() {
            var p = [];
            Object.keys(st.q).forEach(function (k) { p.push(encodeURIComponent(k) + '=' + encodeURIComponent(st.q[k])); });
            return url + (p.length ? (url.indexOf('?') < 0 ? '?' : '&') + p.join('&') : '');
        }
        function load() {
            var u = full(), key = 'dch:' + u;
            root.innerHTML = '<div class="dch-load">' + esc(TXT.loading) + '</div>';
            var ctl = typeof AbortController === 'function' ? new AbortController() : null, timer = setTimeout(function () { if (ctl) { ctl.abort(); } }, 20000);
            fetch(u, { credentials: 'same-origin', headers: { 'Accept': 'application/json' }, signal: ctl ? ctl.signal : undefined })
                .then(function (r) { if (!r.ok) { throw new Error('HTTP ' + r.status); } return r.json(); })
                .then(function (j) {
                    clearTimeout(timer);
                    try { localStorage.setItem(key, JSON.stringify(j)); } catch (e) { /* storage may be blocked */ }
                    paint(root, j, load);
                })
                .catch(function () {
                    clearTimeout(timer);
                    var last = null;
                    try { last = JSON.parse(localStorage.getItem(key) || 'null'); } catch (e) { last = null; }
                    if (last) {
                        paint(root, last, load);
                        var n = document.createElement('div');
                        n.className = 'dch-empty';
                        n.style.marginBottom = '12px';
                        n.textContent = TXT.offline;
                        root.insertBefore(n, root.firstChild);
                        return;
                    }
                    root.innerHTML = '<div class="dch-error"><span>' + esc(TXT.error) + '</span><button type="button" class="dch-btn" data-retry>' + esc(TXT.retry) + '</button></div>';
                    var b = root.querySelector('[data-retry]');
                    if (b) { b.addEventListener('click', load); }
                });
        }
        if (!st.bound) {
            st.bound = true;
            root.addEventListener('click', function (e) {
                if (!CFG.powerbi || !e.target.closest) { return; }
                var s = e.target.closest('[data-dch-slice]'), c = e.target.closest('[data-dch-id]'), d = e.target.closest('[data-dch-drop]'), x = e.target.closest('[data-dch-clear]');
                var vs = e.target.closest('[data-dch-vsave]'), vd = e.target.closest('[data-dch-vdel]');
                if (vs) {
                    var inp = root.querySelector('[data-dch-vname]'), nm = inp ? inp.value.replace(/[<>]/g, '').trim().slice(0, 30) : '';
                    if (!nm) { if (inp) { inp.focus(); } return; }
                    var list = viewsLoad(url).filter(function (v) { return v.name !== nm; });
                    var q = {};
                    Object.keys(st.q).forEach(function (k) { q[k] = st.q[k]; });
                    list.push({ name: nm, q: q });
                    viewsStore(url, list);
                    st.view = list.length - 1;
                    load();
                    return;
                }
                if (vd) {
                    var sel = root.querySelector('[data-dch-view]'), ix = sel && sel.value !== '' ? parseInt(sel.value, 10) : -1, l2 = viewsLoad(url);
                    if (ix >= 0 && ix < l2.length) { l2.splice(ix, 1); viewsStore(url, l2); st.view = null; load(); }
                    return;
                }
                if (s || c || d || x) { st.view = null; }
                if (s) { st.q[s.getAttribute('data-dch-slice')] = s.getAttribute('data-dch-val'); load(); }
                else if (c) {
                    var p = c.getAttribute('data-dch-param'), v = c.getAttribute('data-dch-id');
                    if (st.q[p] === v) { delete st.q[p]; } else { st.q[p] = v; }
                    load();
                } else if (d) { delete st.q[d.getAttribute('data-dch-drop')]; load(); }
                else if (x) { st.q = {}; load(); }
            });
            root.addEventListener('change', function (e) {
                var t = e.target;
                if (!CFG.powerbi || !t || !t.hasAttribute || !t.hasAttribute('data-dch-view')) { return; }
                var l = viewsLoad(url), i = t.value === '' ? -1 : parseInt(t.value, 10);
                if (i >= 0 && i < l.length) { st.q = l[i].q; st.view = i; load(); }
            });
            root.addEventListener('keydown', function (e) {
                if (!CFG.powerbi || (e.key !== 'Enter' && e.key !== ' ') || !e.target.closest) { return; }
                var c = e.target.closest('[data-dch-id]');
                if (c) { e.preventDefault(); c.dispatchEvent(new MouseEvent('click', { bubbles: true })); }
            });
        }
        load();
    }

    /** The toolbar buttons of a page: print charts only, print all, print without charts. */
    function bindPrint(scope) {
        (scope || document).addEventListener('click', function (e) {
            var b = e.target.closest ? e.target.closest('[data-dch-print]') : null;
            if (b) { printMode(b.getAttribute('data-dch-print')); }
        });
    }

    /** Colour palette and light/dark buttons. The palette is kept in a cookie (one year); the page changes at once, with no reload. */
    function bindPalette(scope) {
        (scope || document).addEventListener('click', function (e) {
            var p = e.target.closest ? e.target.closest('[data-dch-palette]') : null;
            if (p) {
                var v = p.getAttribute('data-dch-palette');
                document.documentElement.setAttribute('data-palette', v);
                document.cookie = 'dah_palette=' + encodeURIComponent(v) + ';path=/;max-age=31536000;samesite=lax';
                [].forEach.call(document.querySelectorAll('[data-dch-palette]'), function (x) { x.setAttribute('aria-pressed', String(x === p)); });
            }
            var m = e.target.closest ? e.target.closest('[data-dch-mode]') : null;
            if (m) {
                var mode = m.getAttribute('data-dch-mode');
                if (mode === 'auto') { document.documentElement.removeAttribute('data-theme'); } else { document.documentElement.setAttribute('data-theme', mode); }
                [].forEach.call(document.querySelectorAll('[data-dch-mode]'), function (x) { x.setAttribute('aria-pressed', String(x === m)); });
            }
        });
    }

    function configure(c) {
        if (!c) { return; }
        if (c.types) { CFG.types = c.types; }
        if (c.export !== undefined) { CFG.export = !!c.export; }
        if (c.topN) { CFG.topN = Math.max(2, Math.min(20, parseInt(c.topN, 10) || 8)); }
        if (c.powerbi !== undefined) { CFG.powerbi = !!c.powerbi; }
        if (c.savedViews !== undefined) { CFG.savedViews = !!c.savedViews; }
        if (c.maxPoints) { CFG.maxPoints = Math.max(10, Math.min(2000, parseInt(c.maxPoints, 10) || 400)); }
        if (c.locale) { CFG.locale = c.locale; }
        if (c.labels) { CFG.labels = c.labels; }
    }

    global.DahCharts = {
        version: '8.9',
        types: TYPES,
        configure: configure,
        draw: draw,
        card: card,
        paint: paint,
        dashboard: dashboard,
        bindPrint: bindPrint,
        bindPalette: bindPalette,
        standalone: standalone,
        _render: RENDER
    };
})(window);
