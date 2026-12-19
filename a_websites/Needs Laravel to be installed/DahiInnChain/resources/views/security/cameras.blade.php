{{-- Dahiinn P11.S3 ID-0048 LOCKED R1 --}}
{{-- Dahiinn P11.S3 ID-0033 LOCKED R1: the Cameras page (live wall, camera list, events) --}}
@extends('layouts.app')

@section('title', 'Cameras')

@section('content')
@php
    $pn = collect($props)->pluck('name', 'id')->map(fn ($n) => (string) $n)->all();
    $pick = (string) request('hotel', 'all');
    $pick = array_key_exists($pick, $pn) ? $pick : 'all';
@endphp
<style>
    .cam-chips { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 10px; }
    .cam-chip { border: 1px solid var(--line); background: var(--card); color: inherit; border-radius: 999px; padding: 6px 14px; cursor: pointer; font: inherit; }
    .cam-chip.on { background: var(--brand); color: #fff; border-color: var(--brand); }
    .cam-wall { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 10px; margin-bottom: 18px; }
    .cam-tile { border: 1px solid var(--line); border-radius: 12px; background: var(--card); overflow: hidden; }
    .cam-tile .cam-view { aspect-ratio: 16 / 9; background: #0b1020; display: flex; align-items: center; justify-content: center; color: #9fb0d0; font-size: 13px; text-align: center; padding: 6px; }
    .cam-tile iframe, .cam-tile img { width: 100%; height: 100%; border: 0; object-fit: contain; background: #000; }
    .cam-tile .cam-bar { padding: 8px 10px; display: flex; gap: 8px; align-items: center; justify-content: space-between; flex-wrap: wrap; }
    .cam-token { word-break: break-all; font-family: monospace; padding: 8px; border: 1px dashed var(--line); border-radius: 8px; margin: 6px 0; }
    .cam-ev { border: 1px solid var(--line); border-radius: 12px; padding: 8px 12px; margin-bottom: 8px; background: var(--card); overflow-wrap: anywhere; }
</style>
<div class="narrow-wide">
    <div class="head">
        <h1>Cameras</h1>
    </div>

    <div class="card" style="margin-bottom:14px">
        <p style="margin:0">Dahiinn does not carry or store video. Your browser plays each camera straight from the hotel's own camera system or converter, and every live view is written to the audit log.</p>
        <p class="muted" style="margin:6px 0 0">Your plan allows up to {{ $limit }} camera(s), at most 64 per property. Up to {{ $maxLive }} can play live at once.</p>
    </div>

    @if ($errors->any())
        <div class="alert" role="alert"><ul style="margin:0;padding-inline-start:18px">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    @if ($token)
        <div class="card" style="margin-bottom:14px">
            <p style="margin:0"><strong>Event address and token (shown once, copy them now)</strong></p>
            <p class="muted" style="margin:4px 0">Set the camera or recorder to call this address when it detects something. It can use GET or POST. Add ?kind=motion&amp;note=Lobby if it can send text.</p>
            <div class="cam-token">{{ $eventBase }}/camera/event/{{ $tokenCamera }}?token={{ $token }}</div>
            <p class="muted" style="margin:0">Better, when the camera can send a header: address {{ $eventBase }}/camera/event/{{ $tokenCamera }} and header X-Camera-Token: {{ $token }}</p>
        </div>
    @endif

    <h2>Live wall</h2>
    @if (count($pn) > 1)
        <div class="cam-chips" role="group" aria-label="Choose a hotel">
            <button class="cam-chip" type="button" data-hotel="all">All hotels</button>
            @foreach ($pn as $pid => $pname)<button class="cam-chip" type="button" data-hotel="{{ $pid }}">{{ $pname }}</button>@endforeach
        </div>
    @endif
    <div style="margin-bottom:10px"><button class="btn" type="button" id="cam-all">Show the first {{ $maxLive }} live</button></div>
    @if (count($cameras))
        <div class="cam-wall">
            @foreach ($cameras as $c)
                <div class="cam-tile" data-id="{{ $c->id }}" data-prop="{{ $c->property_id }}" data-live="{{ route('cameras.live', $c->id) }}" data-kind="{{ $c->kind }}">
                    <div class="cam-view"><span>{{ $c->enabled ? 'Not playing' : 'Switched off' }}</span></div>
                    <div class="cam-bar">
                        <span><strong>{{ $c->name }}</strong> <span class="muted">{{ $c->location }}@if (count($pn) > 1) - {{ $pn[$c->property_id] ?? '' }}@endif</span></span>
                        @if ($c->enabled)<button class="btn cam-go" type="button">{{ $c->kind === 'link' ? 'Open' : 'Go live' }}</button>@endif
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="card" style="margin-bottom:18px"><p class="muted" style="margin:0">No cameras yet.</p></div>
    @endif

    <h2>Camera events</h2>
    @forelse ($events as $e)
        <div class="cam-ev">
            <strong>{{ $e->kind_label }}</strong> at {{ $e->camera }}@if ($e->location !== '') ({{ $e->location }})@endif <span class="muted">- {{ $e->created_at }} UTC</span>
            @if ($e->note !== '')<div>{{ $e->note }}</div>@endif
            <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:6px">
                @if ($e->has_snapshot)<a class="btn" href="{{ route('cameras.snapshot', $e->id) }}" target="_blank" rel="noopener noreferrer">Open the snapshot</a>@endif
                @if ($e->incident_id)<span class="muted">An incident was made.</span>@else
                    <form method="POST" action="{{ route('cameras.incident', $e->id) }}">@csrf<button class="btn" type="submit">Make a Security incident</button></form>
                @endif
            </div>
        </div>
    @empty
        <div class="card" style="margin-bottom:18px"><p class="muted" style="margin:0">No events yet.</p></div>
    @endforelse

    <h2>Camera list</h2>
    @if (! $mayManage)<p class="muted">Only an owner can change the cameras.</p>@endif
    @foreach ($cameras as $c)
        <details class="card" style="margin-bottom:10px">
            <summary><strong>{{ $c->name }}</strong> <span class="muted">{{ $pn[$c->property_id] ?? '' }} - {{ $c->host }} - {{ $c->enabled ? 'on' : 'off' }}</span></summary>
            @if ($mayManage)
                @include('security.camera-form', ['c' => $c, 'props' => $props, 'kinds' => $kinds])
                <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px">
                    <form method="POST" action="{{ route('cameras.token', $c->id) }}" onsubmit="return confirm('Make a new event token? The old one stops working.');">@csrf<button class="btn" type="submit">{{ $c->has_token ? 'New event token' : 'Make an event token' }}</button></form>
                    <form method="POST" action="{{ route('cameras.delete', $c->id) }}" onsubmit="return confirm('Delete this camera and its events?');">@csrf @method('DELETE')<button class="btn btn-ghost" type="submit">Delete this camera</button></form>
                </div>
            @endif
        </details>
    @endforeach
    @if ($mayManage)
        <details class="card" style="margin-bottom:18px"><summary><strong>Add a camera</strong></summary>
            @include('security.camera-form', ['c' => null, 'props' => $props, 'kinds' => $kinds])
        </details>
    @endif
</div>
<script>
(function () {
    var csrf = document.querySelector('meta[name="csrf-token"]');
    var token = csrf ? csrf.getAttribute('content') : '';
    var timers = {};
    function show(tile, text) { var v = tile.querySelector('.cam-view'); v.textContent = ''; var s = document.createElement('span'); s.textContent = text; v.appendChild(s); }
    function safe(u) { return /^https?:\/\//i.test(u); }
    function go(tile) {
        return fetch(tile.getAttribute('data-live'), { method: 'POST', headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (!d.ok || !safe(d.url)) { show(tile, d.error || 'Not available'); return; }
                var v = tile.querySelector('.cam-view');
                if (d.kind === 'link') { window.open(d.url, '_blank', 'noopener,noreferrer'); return; }
                v.textContent = '';
                if (d.kind === 'frame') {
                    var f = document.createElement('iframe');
                    f.setAttribute('sandbox', 'allow-scripts allow-same-origin');
                    f.setAttribute('referrerpolicy', 'no-referrer');
                    f.src = d.url; v.appendChild(f);
                } else {
                    var im = document.createElement('img');
                    im.setAttribute('referrerpolicy', 'no-referrer');
                    var sep = d.url.indexOf('?') === -1 ? '?' : '&';
                    var set = function () { if (!document.hidden) { im.src = d.url + sep + '_=' + Date.now(); } };
                    set(); v.appendChild(im);
                    var id = tile.getAttribute('data-id');
                    if (timers[id]) { clearInterval(timers[id]); }
                    timers[id] = setInterval(set, Math.max(2, d.refresh || 5) * 1000);
                }
            })
            .catch(function () { show(tile, 'Could not start'); });
    }
    function pick(h) {
        document.querySelectorAll('.cam-chip').forEach(function (c) { c.classList.toggle('on', c.getAttribute('data-hotel') === h); });
        document.querySelectorAll('.cam-tile').forEach(function (t) {
            var hide = !(h === 'all' || t.getAttribute('data-prop') === h);
            if (hide && t.style.display !== 'none') {
                var id = t.getAttribute('data-id');
                if (timers[id]) { clearInterval(timers[id]); delete timers[id]; }
                if (t.querySelector('iframe, img')) { show(t, 'Not playing'); }
            }
            t.style.display = hide ? 'none' : '';
        });
    }
    document.querySelectorAll('.cam-chip').forEach(function (c) { c.addEventListener('click', function () { pick(c.getAttribute('data-hotel')); }); });
    pick('{{ $pick }}');
    document.querySelectorAll('.cam-tile').forEach(function (t) {
        var b = t.querySelector('.cam-go');
        if (b) { b.addEventListener('click', function () { go(t); }); }
    });
    var all = document.getElementById('cam-all');
    if (all) {
        all.addEventListener('click', function () {
            var tiles = Array.prototype.filter.call(document.querySelectorAll('.cam-tile'), function (t) { return t.style.display !== 'none' && t.querySelector('.cam-go') && t.getAttribute('data-kind') !== 'link'; }).slice(0, {{ $maxLive }});
            tiles.forEach(function (t) { go(t); });
        });
    }
})();
</script>
@endsection
