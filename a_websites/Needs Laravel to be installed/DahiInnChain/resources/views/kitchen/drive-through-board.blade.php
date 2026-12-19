{{-- Dahiinn P11.S3 ID-0051 LOCKED R1 --}}
{{-- Dahiinn P11.S3 ID-0043 LOCKED R1: the Order-ready board (a big screen at the window: ticket numbers that are ready or being made) --}}
@extends('layouts.app')

@section('title', 'Order ready')

@section('content')
<style>
    .dtb { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
    @media (max-width: 700px) { .dtb { grid-template-columns: 1fr; } }
    .dtb h2 { font-size: 26px; margin: 0 0 8px; }
    .dtb-col { border: 1px solid var(--line); border-radius: 14px; padding: 14px; min-height: 50vh; background: var(--card); }
    .dtb-no { display: inline-block; font-size: 44px; font-weight: 800; margin: 6px 10px 6px 0; padding: 4px 16px; border-radius: 12px; border: 2px solid var(--line); }
    .dtb-ready .dtb-no { background: #1f9d55; color: #fff; border-color: #1f9d55; }
    .dtb-no.over { border-color: #e5484d; }
</style>
<div class="narrow-wide">
    <div class="head"><h1>Order ready</h1></div>
    @if (! $prop)
        <div class="card"><p style="margin:0">Choose a property in the top bar first.</p></div>
    @else
        <div class="dtb">
            <div class="dtb-col"><h2>Being made</h2><div id="dtb-prep" aria-live="polite"></div></div>
            <div class="dtb-col dtb-ready"><h2>Ready: please drive to the window</h2><div id="dtb-ready" aria-live="polite"></div></div>
        </div>
    @endif
</div>
<script>
(function () {
    var prep = document.getElementById('dtb-prep'), ready = document.getElementById('dtb-ready');
    if (!prep || !ready) { return; }
    function fill(box, rows) {
        box.textContent = '';
        rows.forEach(function (r) {
            var s = document.createElement('span');
            s.className = 'dtb-no' + (r.over ? ' over' : '');
            s.textContent = r.ticket;
            box.appendChild(s);
        });
    }
    function load() {
        if (document.hidden) { return; }
        fetch('{{ route('drive_through.board_json') }}', { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (!d.ok) { return; }
                fill(prep, d.rows.filter(function (r) { return r.stage === 'ordering' || r.stage === 'preparing'; }));
                fill(ready, d.rows.filter(function (r) { return r.stage === 'ready'; }));
            })
            .catch(function () {});
    }
    load();
    setInterval(load, 8000);
})();
</script>
@endsection
