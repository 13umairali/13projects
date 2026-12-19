{{-- Dahiinn P8.S13 ID-0009 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Power BI key made')

@section('content')
<div class="narrow-wide">
    <h1>Your Power BI key</h1>
    <div class="alert alert-warn">This key is shown <strong>once</strong>. Copy it now and keep it private, like a password. Anyone who has it can read the tables below until it expires ({{ $made['days'] }} days) or you revoke it.</div>
    <p><code id="pbi-key" style="font-size:1.1rem;word-break:break-all">{{ $made['key'] }}</code>
       <button type="button" class="btn" id="copy-key">Copy the key</button></p>

    <h2>The tables</h2>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Table</th><th>Address (CSV)</th><th>Power BI file</th></tr></thead>
            <tbody>
            @foreach ($links as $l)
                <tr>
                    <td>{{ $l['label'] }}</td>
                    <td><input type="text" readonly value="{{ $l['csv'] }}" style="width:100%" onclick="this.select()"></td>
                    <td><button type="button" class="btn dl-pbids" data-url="{{ $l['csv'] }}" data-name="{{ $l['key'] }}">Download .pbids</button></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <p class="muted">Each address also works as JSON: change <code>.csv</code> to <code>.json</code>. Add <code>&amp;since=2026-01-01</code> to read only rows changed since that day. <code>{{ $base }}</code> lists the tables and their columns.</p>

    <h2>Use it in Power BI Desktop</h2>
    <ol>
        <li>Open Power BI Desktop. Press <strong>Get data</strong>, choose <strong>Web</strong>, paste an address from the list above and press <strong>OK</strong>. (Or double-click a downloaded .pbids file and choose Web.)</li>
        <li>If asked how to connect, choose <strong>Anonymous</strong> (the key is already in the address) and press <strong>Connect</strong>.</li>
        <li>Check the preview and press <strong>Load</strong>. Repeat for every table you need.</li>
        <li>Link the tables in <strong>Model view</strong> with the id columns (for example <code>room_type</code> in reservations to <code>record_id</code> in room types) and build your charts.</li>
        <li>Press <strong>Refresh</strong> at any time to read the newest figures.</li>
    </ol>
    <h2>Use it in Excel</h2>
    <ol>
        <li><strong>Data &gt; Get Data &gt; From Other Sources &gt; From Web</strong>, paste the address, choose <strong>Anonymous</strong>, <strong>Connect</strong>, then <strong>Load</strong>. <strong>Refresh All</strong> updates it.</li>
    </ol>
    <p class="muted">Safer way: instead of putting the key in the address, use <strong>Advanced</strong> in the Web dialog, give the address without <code>?key=...</code> and add the HTTP header <code>Authorization</code> with the value <code>Bearer {{ $made['key'] }}</code>.</p>
    <p class="muted">Power BI Desktop and Excel on the same computer can reach a hotel system that runs on this computer. Power BI online (scheduled refresh) needs the system to be reachable from the internet.</p>

    <p><a class="btn btn-primary" href="{{ route('powerbi') }}">Done</a></p>
</div>
<script>
(function () {
    var k = document.getElementById('copy-key'), v = document.getElementById('pbi-key');
    if (k && v) {
        k.addEventListener('click', function () {
            try { navigator.clipboard.writeText(v.textContent.trim()); k.textContent = 'Copied'; } catch (e) { var r = document.createRange(); r.selectNode(v); window.getSelection().addRange(r); }
        });
    }
    document.querySelectorAll('.dl-pbids').forEach(function (b) {
        b.addEventListener('click', function () {
            var o = {version: '0.1', connections: [{details: {protocol: 'web', address: {url: b.getAttribute('data-url')}}, mode: 'Import'}]};
            var a = document.createElement('a');
            a.href = URL.createObjectURL(new Blob([JSON.stringify(o, null, 2)], {type: 'application/json'}));
            a.download = 'dahiinn-' + b.getAttribute('data-name') + '.pbids';
            document.body.appendChild(a); a.click(); a.remove();
        });
    });
})();
</script>
@endsection
