{{-- Dahiinn P7.S3 ID-0011 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Spa day schedule')

@section('content')
<h1>Spa day schedule</h1>
<p class="muted">The bookings of one day for each therapist. Cancelled and no-show bookings are listed but not counted.</p>
<form method="GET" action="{{ route('spa.day') }}" class="card" style="margin-bottom:14px">
    <label for="day">Day</label><input id="day" type="date" name="day" value="{{ $day }}" required>
    <div class="savebar"><button class="btn" type="submit">Show</button> <a class="btn" href="{{ route('reg.spa_bookings.index') }}">All bookings</a></div>
</form>
@if ($error)<div class="alert warn">{{ $error }}</div>@endif
@if ($data)
    @php $cur = app(\App\Services\RecordService::class)->currency(); @endphp
    <div class="card" style="margin-bottom:14px"><strong>{{ $data['count'] }}</strong> booking(s), booked value <strong>{{ \App\Support\Money::format($data['booked_value'], $cur) }}</strong>, treatments done <strong>{{ \App\Support\Money::format($data['done_value'], $cur) }}</strong>.</div>
    @forelse ($data['rows'] as $row)
        <h3>{{ $row['therapist'] }}</h3>
        <div class="table-wrap">
            <table class="list">
                <thead><tr><th>From</th><th>To</th><th>Guest</th><th>Room</th><th>Service</th><th>Status</th><th>Price</th></tr></thead>
                <tbody>
                @forelse ($row['bookings'] as $b)
                    <tr><td>{{ $b['start'] }}</td><td>{{ $b['end'] }}</td><td><a href="{{ route('records.show', ['register' => 'spa_bookings', 'id' => $b['id']]) }}">{{ $b['guest'] }}</a></td><td>{{ $b['room'] }}</td><td>{{ $b['service'] }}</td><td>{{ $b['status'] }}</td><td>{{ \App\Support\Money::format($b['price'], $cur) }}</td></tr>
                @empty
                    <tr><td colspan="7" class="muted">Free all day.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    @empty
        <p class="muted">No therapists yet. Add them under Spa & Leisure > Therapists.</p>
    @endforelse
@endif
@endsection
