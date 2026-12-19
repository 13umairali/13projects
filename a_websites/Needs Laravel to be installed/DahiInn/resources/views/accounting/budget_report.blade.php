{{-- Dahiinn P4.S2 ID-0011 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Budget against actual')

@section('content')
@php $m = fn ($v) => \App\Support\Money::format((int) $v, $currency); @endphp
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'accounting']) }}">Accounting &amp; Finance</a></div>
        <h1>Budget against actual</h1>
    </div>
</div>
<form method="GET" action="{{ route('accounting.budget_report') }}" class="card" style="margin-bottom:14px">
    <div class="form-grid"><div class="field"><label for="year">Year</label><input type="text" id="year" name="year" value="{{ $bv['year'] }}"></div>
    <div class="field"><label for="month">Month (blank = whole year)</label><select id="month" name="month"><option value="">Whole year</option>@for ($i = 1; $i <= 12; $i++)<option value="{{ $i }}" @selected($bv['month'] === $i)>{{ date('F', mktime(0, 0, 0, $i, 1)) }}</option>@endfor</select></div></div>
    <div class="savebar"><button class="btn" type="submit">Show</button></div>
</form>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Account</th><th class="right">Budget</th><th class="right">Actual</th><th class="right">Difference</th><th class="right">Used</th></tr></thead>
        <tbody>
        @forelse ($bv['rows'] as $row)
            <tr><td>{{ $row['account']->title }}</td><td class="right">{{ $m($row['budget']) }}</td><td class="right">{{ $m($row['actual']) }}</td><td class="right">{{ $m($row['variance']) }}</td><td class="right">{{ $row['used'] === null ? '' : $row['used'] . '%' }}</td></tr>
        @empty
            <tr><td colspan="5" class="muted">No budgets for this year. Add them under <a href="{{ \App\Support\Registers::url('budgets') }}">Budgets</a>.</td></tr>
        @endforelse
        <tr><td><strong>Income</strong></td><td class="right"><strong>{{ $m($bv['budget_income']) }}</strong></td><td class="right"><strong>{{ $m($bv['actual_income']) }}</strong></td><td class="right"><strong>{{ $m($bv['actual_income'] - $bv['budget_income']) }}</strong></td><td></td></tr>
        <tr><td><strong>Expenses</strong></td><td class="right"><strong>{{ $m($bv['budget_expense']) }}</strong></td><td class="right"><strong>{{ $m($bv['actual_expense']) }}</strong></td><td class="right"><strong>{{ $m($bv['actual_expense'] - $bv['budget_expense']) }}</strong></td><td></td></tr>
        <tr><td><strong>Profit</strong></td><td class="right"><strong>{{ $m($bv['budget_net']) }}</strong></td><td class="right"><strong>{{ $m($bv['actual_net']) }}</strong></td><td class="right"><strong>{{ $m($bv['actual_net'] - $bv['budget_net']) }}</strong></td><td></td></tr>
        </tbody>
    </table>
</div>
@endsection
