{{-- Dahiinn P8.S2 ID-0010 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Transport day board')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('reg.trips.index') }}">Trips</a></div>
        <h1>Transport day board {{ $date }}</h1>
    </div>
</div>
<form method="GET" action="{{ route('transport.board') }}" style="margin-bottom:12px">
    <input type="date" name="date" value="{{ $date }}" aria-label="Day">
    <button class="btn" type="submit">Show</button>
</form>
@foreach ($warnings as $w)<p style="color:var(--warn)">{{ $w }}</p>@endforeach
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Time</th><th>Trip</th><th>Passenger</th><th>From - To</th><th>Vehicle</th><th>Driver</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($trips as $t)
            @php
                $v = !empty($t->data['vehicle']) ? \App\Models\Record::query()->where('register', 'vehicles')->find($t->data['vehicle']) : null;
                $d = !empty($t->data['driver']) ? \App\Models\Record::query()->where('register', 'drivers')->find($t->data['driver']) : null;
            @endphp
            <tr><td>{{ $t->data['time'] ?? '' }}</td>
                <td><a href="{{ route('records.show', ['register' => 'trips', 'id' => $t->id]) }}">{{ $t->data['number'] ?? '' }}</a></td>
                <td>{{ $t->data['passenger'] ?? '' }} ({{ $t->data['pax'] ?? '' }})</td>
                <td>{{ $t->data['pickup'] ?? '' }} - {{ $t->data['dropoff'] ?? '' }}</td>
                <td>{{ $v ? ($v->data['plate'] ?? '') : '-' }}</td><td>{{ $d ? ($d->data['name'] ?? '') : '-' }}</td>
                <td>{{ $t->data['status'] ?? '' }}</td></tr>
        @empty
            <tr><td colspan="7" class="muted">No trips on this day.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<p class="muted">Trips of the day by time. Warnings above are papers (insurance, fitness, licence) that end within 30 days.</p>
@endsection
