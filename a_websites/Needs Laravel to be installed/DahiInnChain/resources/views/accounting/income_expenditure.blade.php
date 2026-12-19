{{-- Dahiinn P4.S2 ID-0008 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Income & Expenditure')

@section('content')
@php $m = fn ($v) => \App\Support\Money::format((int) $v, $currency); @endphp
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'accounting']) }}">Accounting &amp; Finance</a></div>
        <h1>Income &amp; Expenditure</h1>
    </div>
</div>
<form method="GET" action="{{ route('accounting.income_expenditure') }}" class="card" style="margin-bottom:14px">
    <div class="form-grid"><div class="field"><label for="from">From</label><input type="date" id="from" name="from" value="{{ $ie['from'] }}"></div>
    <div class="field"><label for="to">To</label><input type="date" id="to" name="to" value="{{ $ie['to'] }}"></div></div>
    <div class="savebar"><button class="btn" type="submit">Show</button></div>
</form>
<p class="muted">Cash basis: what Receipts brought in and what Payments and Expenses paid out in this period.</p>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Account</th><th class="right">Amount</th></tr></thead>
        <tbody>
        <tr><td colspan="2"><strong>Income received</strong></td></tr>
        @forelse ($ie['income'] as $row)
            <tr><td>{{ $row['account']->title }}</td><td class="right">{{ $m($row['amount']) }}</td></tr>
        @empty
            <tr><td colspan="2" class="muted">Nothing received in this period.</td></tr>
        @endforelse
        <tr><td><strong>Total received</strong></td><td class="right"><strong>{{ $m($ie['income_total']) }}</strong></td></tr>
        <tr><td colspan="2"><strong>Expenditure paid</strong></td></tr>
        @forelse ($ie['expenditure'] as $row)
            <tr><td>{{ $row['account']->title }}</td><td class="right">{{ $m($row['amount']) }}</td></tr>
        @empty
            <tr><td colspan="2" class="muted">Nothing paid in this period.</td></tr>
        @endforelse
        <tr><td><strong>Total paid</strong></td><td class="right"><strong>{{ $m($ie['expenditure_total']) }}</strong></td></tr>
        <tr><td><strong>{{ $ie['surplus'] >= 0 ? 'Surplus' : 'Deficit' }}</strong></td><td class="right"><strong>{{ $m($ie['surplus']) }}</strong></td></tr>
        </tbody>
    </table>
</div>
@endsection
