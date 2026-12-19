{{-- Dahiinn P2.S4 ID-0015 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Check out')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('front_desk.check_out') }}">Check-out</a></div>
        <h1>Check out {{ $d['guest_name'] ?? '' }} <span class="muted">{{ $d['number'] ?? '' }}</span></h1>
    </div>
    <div class="inline"><a class="btn" href="{{ route('records.show', ['register' => 'reservations', 'id' => $rec->id]) }}">Reservation</a></div>
</div>
<div class="card">
    <dl class="facts">
        <dt>Room</dt><dd>{{ $room ?: '-' }}</dd>
        <dt>Stay</dt><dd>{{ $d['check_in'] ?? '' }} to {{ $d['check_out'] ?? '' }} (arrived {{ str_replace('T', ' ', (string) ($d['arrived_at'] ?? '-')) }})</dd>
        <dt>Total price</dt><dd>{{ \App\Support\Money::format((int) ($d['total'] ?? 0), $currency) }}</dd>
    </dl>
    @if (($d['check_out'] ?? '') > $today)<p class="muted">The planned departure is {{ $d['check_out'] }}: this is an early departure.</p>@endif
    @if (($d['check_out'] ?? '') < $today)<p class="muted">The planned departure was {{ $d['check_out'] }}: the guest stayed longer.</p>@endif
    @if (($d['status'] ?? '') === 'checked_in')
    <form method="POST" action="{{ route('front_desk.check_out.save', ['id' => $rec->id]) }}">
        @csrf
        <p class="muted">The room becomes dirty. Loyalty points are added when the guest has a profile. Paying the bill comes with Billing (sub-phase 2.5): nothing is charged here yet.</p>
        <div class="savebar"><button class="btn btn-primary" type="submit" data-confirm="Check this guest out?">Check out</button></div>
    </form>
    @else
        <p class="muted">This reservation is {{ str_replace('_', '-', (string) ($d['status'] ?? '')) }}: it cannot be checked out.</p>
    @endif
</div>
@endsection
