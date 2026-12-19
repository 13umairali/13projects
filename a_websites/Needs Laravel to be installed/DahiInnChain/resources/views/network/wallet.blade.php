{{-- Dahiinn P6.S2 ID-0014 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Wallet')

@section('content')
<h1>Wallet</h1>
@include('network._tabs', ['active' => 'wallet', 'type' => ($type ?? 'account')])
@forelse ($bal as $cur => $b)
    <div class="card" style="margin-bottom:10px">
        <strong>{{ $cur }}</strong>: balance {{ \App\Support\Money::format($b['balance'], $cur) }},
        waiting for payout {{ \App\Support\Money::format($b['reserved'], $cur) }},
        available {{ \App\Support\Money::format($b['available'], $cur) }}
    </div>
@empty
    <p class="muted">The wallet is empty.</p>
@endforelse
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Date</th><th>Kind</th><th>Amount</th><th>Note</th></tr></thead>
        <tbody>
        @forelse ($entries as $e)
            <tr><td>{{ substr((string) $e->created_at, 0, 10) }}</td><td>{{ $e->kind }}</td><td>{{ \App\Support\Money::format((int) $e->amount_minor, $e->currency_code) }}</td><td>{{ $e->note }}</td></tr>
        @empty
            <tr><td colspan="4" class="muted">No movement yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
