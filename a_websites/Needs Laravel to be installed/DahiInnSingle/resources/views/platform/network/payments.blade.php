{{-- Dahiinn P6.S2 ID-0018 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Network payments')

@section('content')
<h1>Network</h1>
@include('platform._nav', ['active' => 'network'])
@include('platform.network._tabs', ['a' => 'payments'])
<form method="POST" action="{{ route('platform.network.payments.store') }}" class="card" style="margin-bottom:14px">
    @csrf
    <p class="muted">Record a subscription payment. The referrer gets {{ $referral }}% and the network {{ $network }}% of it.</p>
    <div class="grid">
        <div><label for="account">Hotel</label>
            <select id="account" name="account" required>@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></div>
        <div><label for="amount">Amount</label><input id="amount" name="amount" value="{{ old('amount') }}" required></div>
        <div><label for="currency">Currency</label><input id="currency" name="currency" value="{{ old('currency', 'USD') }}" maxlength="3" required></div>
        <div><label for="paid_on">Paid on</label><input id="paid_on" type="date" name="paid_on" value="{{ old('paid_on', date('Y-m-d')) }}" required></div>
        <div><label for="reference">Reference</label><input id="reference" name="reference" value="{{ old('reference') }}"></div>
        <div><label for="note">Note</label><input id="note" name="note" value="{{ old('note') }}"></div>
    </div>
    <div class="savebar"><button class="btn btn-primary" type="submit">Record the payment</button></div>
</form>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Paid on</th><th>Hotel</th><th>Amount</th><th>Reference</th></tr></thead>
        <tbody>
        @forelse ($rows as $p)
            <tr><td>{{ $p->paid_on }}</td><td>{{ $names[$p->hotel_account_id] ?? '' }}</td><td>{{ \App\Support\Money::format((int) $p->amount_minor, $p->currency_code) }}</td><td>{{ $p->reference }}</td></tr>
        @empty
            <tr><td colspan="4" class="muted">No payment yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
