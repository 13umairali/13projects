{{-- Dahiinn P8.S4 ID-0012 LOCKED R3 --}}
@extends('layouts.app')

@section('title', 'Chart Gallery')

@section('content')
<div class="dch-page" id="dch-page">
    <div class="dch-head">
        <div>
            <h1>Chart Gallery</h1>
            <p class="muted">Every chart type with sample numbers (not your hotel's figures).</p>
        </div>
        <div class="dch-toolbar">
            <button type="button" class="dch-btn" data-dch-print="charts">Print charts only</button>
            <a class="dch-btn" href="{{ route('charts.overview') }}">Hotel overview</a>
        </div>
    </div>
    <p class="muted">The colour theme and light or dark mode are chosen in <a href="{{ route('settings.index') }}">Settings</a> (group Look). Change them there and every chart follows.</p>
    <div id="dch-root" data-url="{{ route('charts.data', ['id' => 'gallery']) }}"></div>
</div>
<script src="{{ asset('js/dahiinn-charts.js') }}"></script>
<script>
(function () {
    if (!window.DahCharts) { return; }
    DahCharts.configure(@json($config));
    DahCharts.bindPrint();
    var root = document.getElementById('dch-root');
    DahCharts.dashboard(root, root.getAttribute('data-url'));
})();
</script>
@endsection
