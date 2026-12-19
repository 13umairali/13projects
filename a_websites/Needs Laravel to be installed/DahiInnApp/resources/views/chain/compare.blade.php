{{-- Dahiinn P7.S5 ID-0008 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Property Comparison')

@section('content')
<h1>Property Comparison</h1>
<p class="muted">The properties you may see, side by side, best RevPAR first. Rooms are the declared rooms of each property. ADR = room revenue / rooms sold; RevPAR = room revenue / rooms available. Regions and clusters (set up in Regions &amp; Clusters) are summed below.</p>
<form method="GET" action="{{ route('chain.compare') }}" class="card" style="margin-bottom:14px">
    <div class="grid">
        <div><label for="from">From date</label><input id="from" type="date" name="from" value="{{ $from }}" required></div>
        <div><label for="to">To date</label><input id="to" type="date" name="to" value="{{ $to }}" required></div>
    </div>
    <div class="savebar"><button class="btn" type="submit">Show</button> <a class="btn" href="{{ route('reg.region_clusters.index') }}">Regions &amp; Clusters</a></div>
</form>
@if ($error)<div class="alert warn">{{ $error }}</div>@endif
@if ($data)
    @php $m = fn ($v) => \App\Support\Money::format((int) $v, $cur); @endphp
    <h2>Properties, {{ $data['from'] }} to {{ $data['to'] }}</h2>
    <div class="table-wrap">
        <table class="list">
            <thead><tr><th>#</th><th>Property</th><th>Rooms</th><th>Sold</th><th>Occupancy</th><th>ADR</th><th>RevPAR</th><th>Room revenue</th><th>All charges</th></tr></thead>
            <tbody>
            @foreach ($data['rows'] as $p)
                <tr><td>{{ $p['rank'] }}</td><td>{{ $p['name'] }} <span class="muted">{{ $p['code'] }}</span></td><td>{{ $p['rooms'] }}</td><td>{{ $p['sold'] }}</td><td>{{ $p['occupancy'] }}%</td><td>{{ $m($p['adr']) }}</td><td>{{ $m($p['revpar']) }}</td><td>{{ $m($p['revenue']) }}</td><td>{{ $m($p['charges']) }}</td></tr>
            @endforeach
                @php $t = $data['total']; @endphp
                <tr><td></td><td><strong>Whole chain</strong></td><td>{{ $t['rooms'] }}</td><td>{{ $t['sold'] }}</td><td>{{ $t['occupancy'] }}%</td><td>{{ $m($t['adr']) }}</td><td>{{ $m($t['revpar']) }}</td><td>{{ $m($t['revenue']) }}</td><td>{{ $m($t['charges']) }}</td></tr>
            </tbody>
        </table>
    </div>
    <h2 style="margin-top:18px">Regions and clusters</h2>
    <div class="table-wrap">
        <table class="list">
            <thead><tr><th>Kind</th><th>Name</th><th>Properties</th><th>Rooms</th><th>Sold</th><th>Occupancy</th><th>ADR</th><th>RevPAR</th><th>Room revenue</th></tr></thead>
            <tbody>
            @forelse ($data['clusters'] as $c)
                <tr><td>{{ $c['kind'] }}</td><td>{{ $c['name'] }}</td><td>{{ $c['properties'] }}</td><td>{{ $c['rooms'] }}</td><td>{{ $c['sold'] }}</td><td>{{ $c['occupancy'] }}%</td><td>{{ $m($c['adr']) }}</td><td>{{ $m($c['revpar']) }}</td><td>{{ $m($c['revenue']) }}</td></tr>
            @empty
                <tr><td colspan="9" class="muted">No regions or clusters yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endif
@endsection
