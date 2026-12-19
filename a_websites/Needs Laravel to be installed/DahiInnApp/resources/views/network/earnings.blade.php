{{-- Dahiinn P6.S2 ID-0013 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Earnings')

@section('content')
<h1>Earnings</h1>
@include('network._tabs', ['active' => 'earnings', 'type' => $type])
<p class="muted">You earn {{ $percent }}% of each subscription payment of a hotel linked to you.</p>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Date</th><th>Amount</th><th>Note</th></tr></thead>
        <tbody>
        @forelse ($entries as $e)
            <tr><td>{{ substr((string) $e->created_at, 0, 10) }}</td><td>{{ \App\Support\Money::format((int) $e->amount_minor, $e->currency_code) }}</td><td>{{ $e->note }}</td></tr>
        @empty
            <tr><td colspan="3" class="muted">No earning yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
