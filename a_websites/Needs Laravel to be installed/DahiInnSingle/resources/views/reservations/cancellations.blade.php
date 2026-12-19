{{-- Dahiinn P2.S2 ID-0014 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Cancellations and no-shows')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'reservations']) }}">Reservations</a></div>
        <h1>Cancellations &amp; no-shows</h1>
    </div>
    <div class="inline"><a class="btn" href="{{ \App\Support\Registers::url('reservations') }}">All reservations</a></div>
</div>
<div class="card" style="margin-bottom:14px">
    <dl class="facts">
        <dt>Cancelled</dt><dd>{{ $cancelled }}</dd>
        <dt>No-shows</dt><dd>{{ $noShows }}</dd>
        <dt>Cancellation fees</dt><dd>{{ \App\Support\Money::format($fees, $currency) }}</dd>
    </dl>
    <p class="muted" style="margin:6px 0 0">The latest 200 are shown. A fee is the price of the first night when the rate plan is not refundable or the guest cancelled too late, and for a no-show.</p>
</div>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Reservation</th><th>Status</th><th>Room type</th><th>Stay</th><th>Cancelled on</th><th>Reason</th><th class="right">Fee</th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr>
                <td><a href="{{ route('records.show', ['register' => 'reservations', 'id' => $r['id']]) }}">{{ $r['title'] }}</a></td>
                <td>{{ $r['status'] === 'no_show' ? 'No-show' : 'Cancelled' }}</td>
                <td>{{ $r['type'] }}</td>
                <td>{{ $r['in'] }} to {{ $r['out'] }}</td>
                <td>{{ $r['on'] ?: '-' }}</td>
                <td>{{ $r['reason'] ?: '-' }}</td>
                <td class="right">{{ \App\Support\Money::format($r['fee'], $currency) }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">No cancellations or no-shows.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
