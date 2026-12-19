{{-- Dahiinn P2.S2 ID-0016 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Waitlist match')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ \App\Support\Registers::url('waitlist') }}">Waitlist</a></div>
        <h1>Match with free rooms</h1>
    </div>
</div>
@if (!$ready)
    <div class="card"><p>Choose one property in the top bar first. Free rooms are counted for a single property.</p></div>
@else
    <h3>A room is free now ({{ count($matches) }})</h3>
    <div class="table-wrap">
        <table class="list">
            <thead><tr><th>Guest</th><th>Room type</th><th>Stay</th><th class="right">Price</th><th class="right">Action</th></tr></thead>
            <tbody>
            @forelse ($matches as $m)
                <tr>
                    <td>{{ $m['guest'] }}<div class="muted">{{ $m['phone'] }}</div></td><td>{{ $m['type'] }}</td><td>{{ $m['in'] }} to {{ $m['out'] }}</td>
                    <td class="right">{{ \App\Support\Money::format((int) $m['total'], $currency) }}</td>
                    <td class="right"><a class="btn btn-sm btn-primary" href="{{ $m['url'] }}">Make a reservation</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">Nobody on the list can be booked right now.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <h3 style="margin-top:18px">Still waiting ({{ count($others) }})</h3>
    <div class="table-wrap">
        <table class="list">
            <thead><tr><th>Guest</th><th>Room type</th><th>Stay</th><th>Why not</th></tr></thead>
            <tbody>
            @forelse ($others as $m)
                <tr><td>{{ $m['guest'] }}</td><td>{{ $m['type'] }}</td><td>{{ $m['in'] }} to {{ $m['out'] }}</td><td>{{ $m['why'] ?: 'No free room on some of the nights.' }}</td></tr>
            @empty
                <tr><td colspan="4" class="muted">Nobody else is waiting.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <p class="muted">After you make the reservation, set the waiting-list entry to "Booked".</p>
@endif
@endsection
