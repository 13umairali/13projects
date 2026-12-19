{{-- Dahiinn P8.S5 ID-0010 LOCKED R1 --}}
{{-- Dahiinn P8.S5 ID-0036 LOCKED R9 --}}
@extends('layouts.app')

@section('title', $title)

@section('content')
@php
    $side = (($ui['layout'] ?? 'tiles') === 'sidebar');
    $pending = collect($features)->where('built', false)->count();
@endphp
<div class="head">
    <h1>{{ $title }}</h1>
</div>

@if (!empty($band))
<div class="dch-page dch-sectionband">
    <div class="dch-toolbar">
        <button type="button" class="dch-btn" data-dch-print="charts">Print charts only</button>
        <button type="button" class="dch-btn" data-dch-print="all">Print charts and text</button>
        <button type="button" class="dch-btn" data-dch-print="text">Print without charts</button>
        <span class="sp"></span>
        <a class="dch-btn" href="{{ route('charts.hub') }}">Charts &amp; Power BI</a>
    </div>
    <p class="muted" data-dch-asof></p>
    <div id="dch-root" data-url="{{ $band['url'] }}"></div>
</div>
<script src="{{ asset('js/dahiinn-charts.js') }}"></script>
<script>
(function () {
    if (!window.DahCharts) { return; }
    DahCharts.configure(@json($band['config']));
    DahCharts.bindPrint();
    var root = document.getElementById('dch-root');
    DahCharts.dashboard(root, root.getAttribute('data-url'));
})();
</script>
@endif

<div class="print-text">

@if (count($facts))
    <div class="card" style="margin-bottom:14px">
        <dl class="facts">
            @foreach ($facts as $k => $v)
                <dt>{{ $k }}</dt><dd>{{ $v }}</dd>
            @endforeach
        </dl>
    </div>
@endif

@if ($pending > 0)
    <div class="card" style="margin-bottom:14px">
        <h3>Dashboard</h3>
        <p class="muted" style="margin:0">Counts, charts and recent entries for this section arrive together with its screens in sub-phase {{ $phase }}. Nothing on this page is sample data.</p>
    </div>
@endif

<h2>Sub-features</h2>
@if (count($features))
    @if (! $side)
        <div class="home-grid">
            @foreach ($features as $f)
                <a class="home-tile" href="{{ $f['url'] }}"><span class="name">{{ $f['label'] }}</span></a>
            @endforeach
        </div>
    @else
        <div class="table-wrap">
            <table class="list feature-table">
                <thead><tr><th>Sub-feature</th><th>Status</th></tr></thead>
                <tbody>
                @foreach ($features as $f)
                    <tr>
                        <td><a href="{{ $f['url'] }}">{{ $f['label'] }}</a></td>
                        <td>@if ($f['built'])<span class="badge badge-active">Open</span>@else<span class="muted">Arrives in sub-phase {{ $f['phase'] }}</span>@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
@else
    <div class="card"><p class="muted" style="margin:0">No sub-feature is ticked for this section in Settings.</p></div>
@endif
</div>
@endsection
