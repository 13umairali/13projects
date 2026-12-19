{{-- Dahiinn P4.S2 ID-0009 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Balance Sheet')

@section('content')
@php $m = fn ($v) => \App\Support\Money::format((int) $v, $currency); @endphp
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'accounting']) }}">Accounting &amp; Finance</a></div>
        <h1>Balance Sheet</h1>
    </div>
</div>
<form method="GET" action="{{ route('accounting.balance_sheet') }}" class="card" style="margin-bottom:14px">
    <div class="form-grid"><div class="field"><label for="as_of">As of</label><input type="date" id="as_of" name="as_of" value="{{ $bs['as_of'] }}"></div></div>
    <div class="savebar"><button class="btn" type="submit">Show</button></div>
</form>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Code</th><th>Account</th><th class="right">Amount</th></tr></thead>
        <tbody>
        <tr><td colspan="3"><strong>Assets</strong></td></tr>
        @forelse ($bs['assets'] as $row)
            <tr><td>{{ $row['account']->data['code'] ?? '' }}</td><td>{{ $row['account']->data['name'] ?? '' }}</td><td class="right">{{ $m($row['amount']) }}</td></tr>
        @empty
            <tr><td colspan="3" class="muted">None.</td></tr>
        @endforelse
        <tr><td colspan="2"><strong>Total assets</strong></td><td class="right"><strong>{{ $m($bs['assets_total']) }}</strong></td></tr>
        <tr><td colspan="3"><strong>Liabilities</strong></td></tr>
        @forelse ($bs['liabilities'] as $row)
            <tr><td>{{ $row['account']->data['code'] ?? '' }}</td><td>{{ $row['account']->data['name'] ?? '' }}</td><td class="right">{{ $m($row['amount']) }}</td></tr>
        @empty
            <tr><td colspan="3" class="muted">None.</td></tr>
        @endforelse
        <tr><td colspan="2"><strong>Total liabilities</strong></td><td class="right"><strong>{{ $m($bs['liabilities_total']) }}</strong></td></tr>
        <tr><td colspan="3"><strong>Equity</strong></td></tr>
        @forelse ($bs['equity'] as $row)
            <tr><td>{{ $row['account']->data['code'] ?? '' }}</td><td>{{ $row['account']->data['name'] ?? '' }}</td><td class="right">{{ $m($row['amount']) }}</td></tr>
        @empty
            <tr><td colspan="3" class="muted">None.</td></tr>
        @endforelse
        <tr><td></td><td>Profit to date (income minus expenses)</td><td class="right">{{ $m($bs['profit']) }}</td></tr>
        <tr><td colspan="2"><strong>Total equity</strong></td><td class="right"><strong>{{ $m($bs['equity_total']) }}</strong></td></tr>
        <tr><td colspan="2"><strong>Liabilities plus equity</strong></td><td class="right"><strong>{{ $m($bs['liabilities_total'] + $bs['equity_total']) }}</strong></td></tr>
        </tbody>
    </table>
</div>
<p>@if ($bs['balanced'])<strong>The balance sheet balances.</strong>@else<strong>The balance sheet does NOT balance: please tell support.</strong>@endif</p>
@endsection
