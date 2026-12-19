{{-- Dahiinn P3.S6 ID-0008 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Event orders')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'banquets']) }}">Banquets &amp; Events</a></div>
        <h1>Event orders</h1>
        <div class="muted">Coming events, soonest first. Open an event to add its food, drink and extras.</div>
    </div>
    <div class="inline"><a class="btn" href="{{ \App\Support\Registers::url('event_bookings') }}">All bookings</a><a class="btn" href="{{ route('banquets.billing') }}">Event billing</a></div>
</div>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Event</th><th>Date</th><th>Time</th><th>Hall</th><th class="right">Guests</th><th>Status</th><th class="right">Extras ordered</th></tr></thead>
        <tbody>
        @forelse ($rows as $b)
            <tr>
                <td><a href="{{ route('records.show', ['register' => 'event_bookings', 'id' => $b->id]) }}">{{ $b->title }}</a></td>
                <td>{{ $b->data['date'] ?? '' }}</td><td>{{ $b->data['start'] ?? '' }} - {{ $b->data['end'] ?? '' }}</td>
                <td>{{ $halls[$b->data['hall'] ?? ''] ?? '-' }}</td><td class="right">{{ $b->data['guests'] ?? '' }}</td>
                <td>{{ ucfirst($b->data['status'] ?? '') }}</td><td class="right">{{ \App\Support\Money::format($extra[(string) $b->id] ?? 0, $currency) }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">No coming events.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
