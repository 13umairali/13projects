{{-- Dahiinn P4.S2 ID-0007 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Profit & Loss')

@section('content')
@php $m = fn ($v) => \App\Support\Money::format((int) $v, $currency); @endphp
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'accounting']) }}">Accounting &amp; Finance</a></div>
        <h1>Profit &amp; Loss</h1>
    </div>
</div>
<form method="GET" action="{{ route('accounting.profit_loss') }}" class="card" style="margin-bottom:14px">
    <div class="form-grid"><div class="field"><label for="from">From</label><input type="date" id="from" name="from" value="{{ $pl['from'] }}"></div>
    <div class="field"><label for="to">To</label><input type="date" id="to" name="to" value="{{ $pl['to'] }}"></div></div>
    <div class="savebar"><button class="btn" type="submit">Show</button></div>
</form>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Account</th><th class="right">{{ $pl['from'] }} to {{ $pl['to'] }}</th><th class="right">Before ({{ $pl['prev_from'] }} to {{ $pl['prev_to'] }})</th></tr></thead>
        <tbody>
        <tr><td colspan="3"><strong>Income</strong></td></tr>
        @forelse ($pl['income'] as $row)
            <tr><td>{{ $row['account']->title }}</td><td class="right">{{ $m($row['amount']) }}</td><td class="right">{{ $m($row['previous']) }}</td></tr>
        @empty
            <tr><td colspan="3" class="muted">No income in this period.</td></tr>
        @endforelse
        <tr><td><strong>Total income</strong></td><td class="right"><strong>{{ $m($pl['income_total']) }}</strong></td><td class="right"><strong>{{ $m($pl['prev_income_total']) }}</strong></td></tr>
        <tr><td colspan="3"><strong>Expenses</strong></td></tr>
        @forelse ($pl['expense'] as $row)
            <tr><td>{{ $row['account']->title }}</td><td class="right">{{ $m($row['amount']) }}</td><td class="right">{{ $m($row['previous']) }}</td></tr>
        @empty
            <tr><td colspan="3" class="muted">No expenses in this period.</td></tr>
        @endforelse
        <tr><td><strong>Total expenses</strong></td><td class="right"><strong>{{ $m($pl['expense_total']) }}</strong></td><td class="right"><strong>{{ $m($pl['prev_expense_total']) }}</strong></td></tr>
        <tr><td><strong>{{ $pl['net'] >= 0 ? 'Net profit' : 'Net loss' }}</strong></td><td class="right"><strong>{{ $m($pl['net']) }}</strong></td><td class="right"><strong>{{ $m($pl['prev_net']) }}</strong></td></tr>
        </tbody>
    </table>
</div>
@endsection
