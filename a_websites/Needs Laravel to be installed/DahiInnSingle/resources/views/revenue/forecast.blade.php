{{-- Dahiinn P8.S2 ID-0008 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Forecast')

@section('content')
<h1>Forecast</h1>
<p class="muted">What is on the books: reservations that hold a room (tentative, confirmed, in-house) and group blocks. This is not a prediction of the bookings still to come. Revenue is the reservation total divided over its nights.</p>
@include('revenue._form', ['action' => route('revenue.forecast'), 'types' => null, 'type' => '', 'from' => $from, 'days' => $days, 'max' => 120])
@if ($error)<div class="alert warn">{{ $error }}</div>@endif
@if ($data)
    @php $cur = app(\App\Services\RecordService::class)->currency(); $s = $data['summary']; @endphp
    <div class="card" style="margin-bottom:14px">
        Whole period: occupancy <strong>{{ $s['occupancy'] }}%</strong>, ADR <strong>{{ \App\Support\Money::format($s['adr'], $cur) }}</strong>, RevPAR <strong>{{ \App\Support\Money::format($s['revpar'], $cur) }}</strong>, room revenue <strong>{{ \App\Support\Money::format($s['revenue'], $cur) }}</strong>.
    </div>
    <div class="table-wrap">
        <table class="list">
            <thead><tr><th>Date</th><th>Rooms</th><th>Sold</th><th>Free</th><th>Occupancy</th><th></th><th>ADR</th><th>RevPAR</th><th>Revenue</th></tr></thead>
            <tbody>
            @foreach ($data['rows'] as $r)
                <tr><td>{{ $r['date'] }}</td><td>{{ $r['rooms'] }}</td><td>{{ $r['sold'] }}</td><td>{{ $r['available'] }}</td><td>{{ $r['occupancy'] }}%</td>
                    <td style="width:160px"><div style="background:var(--line);border-radius:6px;height:10px"><div style="width:{{ min(100, $r['occupancy']) }}%;background:linear-gradient(90deg,var(--brand-2),var(--brand));height:10px;border-radius:6px"></div></div></td>
                    <td>{{ \App\Support\Money::format($r['adr'], $cur) }}</td><td>{{ \App\Support\Money::format($r['revpar'], $cur) }}</td><td>{{ \App\Support\Money::format($r['revenue'], $cur) }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
