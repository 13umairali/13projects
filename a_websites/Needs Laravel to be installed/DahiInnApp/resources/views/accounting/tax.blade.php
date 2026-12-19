{{-- Dahiinn P4.S2 ID-0010 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Tax')

@section('content')
@php $m = fn ($v) => \App\Support\Money::format((int) $v, $currency); @endphp
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'accounting']) }}">Accounting &amp; Finance</a></div>
        <h1>Tax</h1>
    </div>
</div>
<form method="GET" action="{{ route('accounting.tax') }}" class="card" style="margin-bottom:14px">
    <div class="form-grid"><div class="field"><label for="from">From</label><input type="date" id="from" name="from" value="{{ $tx['from'] }}"></div>
    <div class="field"><label for="to">To</label><input type="date" id="to" name="to" value="{{ $tx['to'] }}"></div></div>
    <div class="savebar"><button class="btn" type="submit">Show</button></div>
</form>
<p class="muted">The movement of the tax accounts named in <a href="{{ \App\Support\Registers::url('tax_rates') }}">Tax Rates</a> during this period.@if ($canAdd) <a href="{{ \App\Support\Registers::url('tax_rates') }}/new">Add a tax rate</a>.@endif</p>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Account</th><th>Rates</th><th>Kind</th><th class="right">Amount</th></tr></thead>
        <tbody>
        @forelse ($tx['rows'] as $row)
            <tr><td>{{ $row['account']->title }}</td><td>{{ $row['rates'] }}</td><td>{{ $row['kind'] === 'output' ? 'Collected' : 'Paid' }}</td><td class="right">{{ $m($row['amount']) }}</td></tr>
        @empty
            <tr><td colspan="4" class="muted">No tax rates yet. Add one to see tax here.</td></tr>
        @endforelse
        <tr><td colspan="3"><strong>Tax collected</strong></td><td class="right"><strong>{{ $m($tx['output']) }}</strong></td></tr>
        <tr><td colspan="3"><strong>Tax paid</strong></td><td class="right"><strong>{{ $m($tx['input']) }}</strong></td></tr>
        <tr><td colspan="3"><strong>{{ $tx['payable'] >= 0 ? 'Tax payable' : 'Tax refundable' }}</strong></td><td class="right"><strong>{{ $m($tx['payable']) }}</strong></td></tr>
        </tbody>
    </table>
</div>
@endsection
