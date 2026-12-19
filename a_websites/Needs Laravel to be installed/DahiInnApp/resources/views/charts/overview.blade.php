{{-- Dahiinn P8.S4 ID-0011 LOCKED R3 --}}
@extends('layouts.app')

@section('title', 'Hotel overview - Charts')

@section('content')
<div class="dch-page" id="dch-page">
    <div class="dch-head">
        <div>
            <h1>Hotel overview</h1>
            <p class="muted">Occupancy, money, bookings, reviews and work in one place. Figures follow your permissions.</p>
        </div>
        <div class="dch-toolbar">
            <button type="button" class="dch-btn" data-dch-print="charts">Print charts only</button>
            <button type="button" class="dch-btn" data-dch-print="all">Print charts and tables</button>
            <button type="button" class="dch-btn" data-dch-print="text">Print without charts</button>
            <a class="dch-btn" href="{{ route('charts.gallery') }}">Chart Gallery</a>
        </div>
    </div>
    <p class="muted" data-dch-asof></p>
    <div id="dch-root" data-url="{{ route('charts.data', ['id' => 'overview']) }}"></div>

    <div class="dch-text print-text">
        <h2>Today's arrivals</h2>
        @if (count($tables['arrivals']))
            <table><thead><tr><th>Guest</th><th>Check-in</th><th>Check-out</th><th>Adults</th><th>Status</th></tr></thead><tbody>
            @foreach ($tables['arrivals'] as $r)<tr><td>{{ $r['name'] }}</td><td>{{ $r['from'] }}</td><td>{{ $r['to'] }}</td><td>{{ $r['adults'] }}</td><td>{{ $r['status'] }}</td></tr>@endforeach
            </tbody></table>
        @else<p class="muted">No arrivals today.</p>@endif
        <h2>Today's departures</h2>
        @if (count($tables['departures']))
            <table><thead><tr><th>Guest</th><th>Check-in</th><th>Check-out</th><th>Adults</th><th>Status</th></tr></thead><tbody>
            @foreach ($tables['departures'] as $r)<tr><td>{{ $r['name'] }}</td><td>{{ $r['from'] }}</td><td>{{ $r['to'] }}</td><td>{{ $r['adults'] }}</td><td>{{ $r['status'] }}</td></tr>@endforeach
            </tbody></table>
        @else<p class="muted">No departures today.</p>@endif
    </div>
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
