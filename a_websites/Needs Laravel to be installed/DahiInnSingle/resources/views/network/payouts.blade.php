{{-- Dahiinn P6.S2 ID-0015 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Payouts')

@section('content')
<h1>Payouts</h1>
@include('network._tabs', ['active' => 'payouts', 'type' => $type])
<form method="POST" action="{{ route('network.payouts.request') }}" class="card" style="margin-bottom:14px">
    @csrf
    <div class="grid">
        <div><label for="amount">Amount</label><input id="amount" name="amount" value="{{ old('amount') }}" required></div>
        <div><label for="currency">Currency</label>
            <select id="currency" name="currency">
                @foreach (array_keys($balances) as $c)<option value="{{ $c }}">{{ $c }}</option>@endforeach
            </select></div>
        <div><label for="method">Pay me by (bank, account or wallet details)</label><input id="method" name="method" value="{{ old('method') }}" required></div>
    </div>
    <div class="savebar"><button class="btn btn-primary" type="submit">Ask for a payout</button></div>
</form>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Asked on</th><th>Amount</th><th>Status</th><th>Answer</th><th></th></tr></thead>
        <tbody>
        @forelse ($rows as $p)
            <tr><td>{{ substr((string) $p->requested_at, 0, 10) }}</td><td>{{ \App\Support\Money::format((int) $p->amount_minor, $p->currency_code) }}</td><td>{{ $p->status }}</td><td>{{ $p->decision_note }}</td>
                <td>@if ($p->status === 'requested')<form method="POST" action="{{ route('network.payouts.cancel', ['id' => $p->id]) }}" class="inline">@csrf<button class="btn btn-danger" type="submit">Cancel</button></form>@endif</td></tr>
        @empty
            <tr><td colspan="5" class="muted">No payout request yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
