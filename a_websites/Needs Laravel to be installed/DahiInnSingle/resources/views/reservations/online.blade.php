{{-- Dahiinn P2.S2 ID-0015 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Online bookings')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'reservations']) }}">Reservations</a></div>
        <h1>Online bookings</h1>
    </div>
    <div class="inline"><a class="btn" href="{{ route('reservations.engine') }}">Booking engine settings</a></div>
</div>
<div class="card" style="margin-bottom:14px"><p style="margin:0">Reservations whose source is <strong>Online</strong>. The public booking page for guests is not part of this sub-phase, so for now these are entered by your staff from an e-mail or a booking site; the booking engine settings (nights, how far ahead) are already checked for them.</p></div>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Reservation</th><th>Status</th><th>Room type</th><th>Stay</th><th class="right">Total</th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr>
                <td><a href="{{ route('records.show', ['register' => 'reservations', 'id' => $r['id']]) }}">{{ $r['title'] }}</a></td>
                <td>{{ ucfirst(str_replace('_', '-', $r['status'])) }}</td>
                <td>{{ $r['type'] }}</td>
                <td>{{ $r['in'] }} to {{ $r['out'] }}</td>
                <td class="right">{{ \App\Support\Money::format($r['total'], $currency) }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">No online bookings yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
