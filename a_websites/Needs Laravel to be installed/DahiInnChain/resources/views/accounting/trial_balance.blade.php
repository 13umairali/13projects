{{-- Dahiinn P4.S1 ID-0012 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Trial balance')

@section('content')
@php $m = fn ($v) => $v ? \App\Support\Money::format((int) $v, $currency) : ''; @endphp
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'accounting']) }}">Accounting &amp; Finance</a></div>
        <h1>Trial balance</h1>
    </div>
</div>
<form method="GET" action="{{ route('accounting.trial_balance') }}" class="card" style="margin-bottom:14px">
    <div class="form-grid"><div class="field"><label for="as_of">As of</label><input type="date" id="as_of" name="as_of" value="{{ $asOf }}"></div></div>
    <div class="savebar"><button class="btn" type="submit">Show</button></div>
</form>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Code</th><th>Account</th><th>Type</th><th class="right">Debit</th><th class="right">Credit</th></tr></thead>
        <tbody>
        @forelse ($tb['rows'] as $row)
            <tr><td>{{ $row['account']->data['code'] ?? '' }}</td><td><a href="{{ route('accounting.ledger', ['account' => $row['account']->id, 'to' => $asOf]) }}">{{ $row['account']->data['name'] ?? '' }}</a></td>
                <td>{{ ucfirst($row['account']->data['type'] ?? '') }}</td><td class="right">{{ $m($row['debit']) }}</td><td class="right">{{ $m($row['credit']) }}</td></tr>
        @empty
            <tr><td colspan="5" class="muted">No entries yet.</td></tr>
        @endforelse
        <tr><td colspan="3"><strong>Total</strong></td><td class="right"><strong>{{ \App\Support\Money::format($tb['debit'], $currency) }}</strong></td><td class="right"><strong>{{ \App\Support\Money::format($tb['credit'], $currency) }}</strong></td></tr>
        </tbody>
    </table>
</div>
<p>@if ($tb['debit'] === $tb['credit'])<strong>The books balance.</strong>@else<strong>The books do NOT balance: please tell support.</strong>@endif</p>
@endsection
