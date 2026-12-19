{{-- Dahiinn P2.S4 ID-0011 LOCKED R2 --}}
@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'front_desk']) }}">Front Desk</a></div>
        <h1>{{ $title }}@if ($day) <span class="muted">{{ $day }}{{ $day === $today ? ' (today)' : '' }}</span>@endif</h1>
    </div>
    <div class="inline">
        <a class="btn" href="{{ route('front_desk.arrivals') }}">Arrivals</a>
        <a class="btn" href="{{ route('front_desk.departures') }}">Departures</a>
        <a class="btn" href="{{ route('front_desk.in_house') }}">In-House</a>
        @if ($canEdit)<a class="btn btn-primary" href="{{ route('front_desk.walk_in') }}">Walk-in</a>@endif
    </div>
</div>
@if ($day)
<form method="GET" class="toolbar" style="margin-bottom:12px">
    <div><label for="date">Day</label><input type="date" id="date" name="date" value="{{ $day }}"></div>
    <div><button class="btn" type="submit">Show</button></div>
</form>
@endif
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Reservation</th><th>Guest</th><th>Room</th><th>Room type</th><th>Stay</th><th class="right">Guests</th><th>State</th><th></th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr>
                <td><a href="{{ route('records.show', ['register' => 'reservations', 'id' => $r['id']]) }}">{{ $r['number'] }}</a></td>
                <td>{{ $r['guest'] }}@if ($r['phone'])<div class="muted">{{ $r['phone'] }}</div>@endif</td>
                <td>{{ $r['room'] ?: '-' }}</td>
                <td>{{ $r['type'] }}</td>
                <td>{{ $r['in'] }} to {{ $r['out'] }}</td>
                <td class="right">{{ $r['heads'] }}</td>
                <td>
                    @php $state = $r['state'] ?? 'in-house'; @endphp
                    {{ ['expected' => 'Expected', 'late' => 'Late: arrival date has passed', 'arrived' => 'Arrived', 'due' => 'Due to leave', 'overdue' => 'Overdue: should have left', 'left' => 'Left', 'in-house' => 'In-house'][$state] ?? $state }}
                    @if ($r['status'] === 'tentative')<div class="muted">Tentative: confirm first</div>@endif
                </td>
                <td class="right">
                    @if ($canEdit)
                        @if (in_array($r['status'], ['confirmed'], true) && in_array($state, ['expected', 'late'], true))<a class="btn btn-primary" href="{{ route('front_desk.check_in.form', ['id' => $r['id']]) }}">Check in</a>@endif
                        @if ($r['status'] === 'checked_in')
                            <a class="btn" href="{{ route('front_desk.check_out.form', ['id' => $r['id']]) }}">Check out</a>
                            <a class="btn" href="{{ route('front_desk.move.form', ['id' => $r['id']]) }}">Move room</a>
                        @endif
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="muted">Nothing to show.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@if ($kind === 'arrivals')<p class="muted">Late arrivals (arrival date passed, not checked in) are listed on today's page. A guest can only be checked in when the reservation is confirmed.</p>@endif
@if ($kind === 'departures')<p class="muted">Overdue guests are in-house after their planned departure date: check them out or change the departure date. The night audit waits for them.</p>@endif
@endsection
