{{-- Dahiinn P3.S6 ID-0009 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Event billing')

@section('content')
@php $m = fn ($v) => \App\Support\Money::format((int) $v, $currency); @endphp
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'banquets']) }}">Banquets &amp; Events</a></div>
        <h1>Event billing</h1>
        <div class="muted">Price = hall rent + package per guest x guests + the event order lines. Open an event to take a payment.</div>
    </div>
    <div class="inline">
        @if ($open)<a class="btn" href="{{ route('banquets.billing') }}">Show all</a>@else<a class="btn" href="{{ route('banquets.billing', ['open' => 1]) }}">Only with a balance</a>@endif
        <a class="btn" href="{{ \App\Support\Registers::url('event_payments') }}">Payments</a>
    </div>
</div>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Event</th><th>Date</th><th>Status</th><th class="right">Total</th><th class="right">Paid</th><th class="right">Balance</th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr>
                <td><a href="{{ route('records.show', ['register' => 'event_bookings', 'id' => $r['b']->id]) }}">{{ $r['b']->title }}</a></td>
                <td>{{ $r['b']->data['date'] ?? '' }}</td><td>{{ ucfirst($r['b']->data['status'] ?? '') }}</td>
                <td class="right">{{ $m($r['total']) }}</td><td class="right">{{ $m($r['paid']) }}</td><td class="right">{{ $m($r['balance']) }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">No events.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
