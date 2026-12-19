{{-- Dahiinn P2.S4 ID-0018 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Night audit')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'front_desk']) }}">Front Desk</a></div>
        <h1>Night audit</h1>
    </div>
</div>
@if (!$ready)
    <div class="card"><p>Choose one property in the top bar first: a night audit belongs to a single property.</p></div>
@else
<div class="card" style="margin-bottom:14px">
    <h3>Business day to close: {{ $day }}@if ($day > $today) <span class="muted">(not before that day)</span>@endif</h3>
    <dl class="facts">
        <dt>Guests in-house (rooms)</dt><dd>{{ $p['in_house'] }} ({{ $p['heads'] }} guests)</dd>
        <dt>Occupancy</dt><dd>{{ number_format($p['occupancy_tenths'] / 10, 1) }}% of {{ $p['sellable'] }} sellable rooms</dd>
        <dt>Room revenue (price of stays in-house, per night)</dt><dd>{{ \App\Support\Money::format($p['room_revenue'], $currency) }}</dd>
        <dt>Arrived that day / left that day</dt><dd>{{ $p['arrivals'] }} / {{ $p['departures'] }}</dd>
        <dt>Overdue departures (still in-house)</dt><dd>{{ $p['overdue'] }}@if ($p['overdue'] > 0) - blocks the audit @endif</dd>
        <dt>Arrivals not checked in</dt><dd>{{ $p['unresolved'] }}@if ($p['unresolved'] > 0) - check in, cancel, or mark as no-shows @endif</dd>
    </dl>
    @if ($canClose)
    <form method="POST" action="{{ route('front_desk.night_audit.close') }}" style="margin-top:10px">
        @csrf
        <p><label><input type="checkbox" name="mark_no_shows" value="1"> Mark the remaining arrivals as no-shows (the no-show fee applies)</label></p>
        <div class="savebar"><button class="btn btn-primary" type="submit" data-confirm="Close business day {{ $day }}?">Close the business day</button></div>
    </form>
    @else
        <p class="muted">Your role may look at the audit but not close it.</p>
    @endif
</div>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Day</th><th class="right">Arrived</th><th class="right">Left</th><th class="right">In-house rooms</th><th class="right">Guests</th><th class="right">No-shows</th><th class="right">Occupancy</th><th class="right">Room revenue</th><th>Closed by</th></tr></thead>
        <tbody>
        @forelse ($audits as $a)
            <tr>
                <td>{{ $a['day'] }}</td><td class="right">{{ $a['arrivals'] ?? 0 }}</td><td class="right">{{ $a['departures'] ?? 0 }}</td><td class="right">{{ $a['in_house'] ?? 0 }}</td>
                <td class="right">{{ $a['heads'] ?? 0 }}</td><td class="right">{{ $a['no_shows'] ?? 0 }}</td>
                <td class="right">{{ number_format(((int) ($a['occupancy_tenths'] ?? 0)) / 10, 1) }}%</td>
                <td class="right">{{ \App\Support\Money::format((int) ($a['room_revenue'] ?? 0), $currency) }}</td><td>{{ $a['closed_by'] ?? '' }}</td>
            </tr>
        @empty
            <tr><td colspan="9" class="muted">No business day has been closed yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<p class="muted">Days are closed one at a time, in order. A closed day is only recorded: it does not lock earlier changes (that comes with Billing).</p>
@endif
@endsection
