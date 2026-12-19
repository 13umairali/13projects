{{-- Dahiinn P8.S2 ID-0009 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Chain Dashboard')

@section('content')
<h1>Chain Dashboard</h1>
<p class="muted">Every property you may see, for one day. Rooms are the declared rooms of each property. Reservations that hold or held a room are counted (confirmed, in house, checked out).</p>
<form method="GET" action="{{ route('chain.dashboard') }}" class="card" style="margin-bottom:14px">
    <label for="day">Day</label><input id="day" type="date" name="day" value="{{ $day }}" required>
    <div class="savebar"><button class="btn" type="submit">Show</button> <a class="btn" href="{{ route('chain.compare') }}">Compare properties</a></div>
</form>
@if ($error)<div class="alert warn">{{ $error }}</div>@endif
@if ($data)
    @php $t = $data['total']; @endphp
    <div class="card" style="margin-bottom:14px">Whole chain on {{ $day }}: occupancy <strong>{{ $t['occupancy'] }}%</strong>, in house <strong>{{ $t['inhouse'] }}</strong>, arrivals <strong>{{ $t['arrivals'] }}</strong>, departures <strong>{{ $t['departures'] }}</strong>, room revenue <strong>{{ \App\Support\Money::format($t['revenue'], $cur) }}</strong>, all charges <strong>{{ \App\Support\Money::format($t['charges'], $cur) }}</strong>.</div>
    <div class="grid">
    @forelse ($data['rows'] as $p)
        <div class="card">
            <h3>{{ $p['name'] }} <span class="muted">{{ $p['code'] }}</span></h3>
            <div style="background:var(--line);border-radius:6px;height:10px;margin:6px 0"><div style="width:{{ min(100, $p['occupancy']) }}%;background:linear-gradient(90deg,var(--brand-2),var(--brand));height:10px;border-radius:6px"></div></div>
            <div>Occupancy <strong>{{ $p['occupancy'] }}%</strong> ({{ $p['sold'] }} of {{ $p['rooms'] }} rooms)</div>
            <div>In house {{ $p['inhouse'] }} &middot; Arrivals {{ $p['arrivals'] }} &middot; Departures {{ $p['departures'] }}</div>
            <div>Room revenue {{ \App\Support\Money::format($p['revenue'], $cur) }}</div>
            <div>All charges {{ \App\Support\Money::format($p['charges'], $cur) }}</div>
        </div>
    @empty
        <p class="muted">No properties.</p>
    @endforelse
    </div>
@endif
@endsection
