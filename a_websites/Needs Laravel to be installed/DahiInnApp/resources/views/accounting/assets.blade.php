{{-- Dahiinn P4.S3 ID-0012 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Fixed Assets')

@section('content')
@php $m = fn ($v) => \App\Support\Money::format((int) $v, $currency); @endphp
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'accounting']) }}">Accounting &amp; Finance</a></div>
        <h1>Fixed Assets</h1>
    </div>
</div>
<div class="inline" style="margin-bottom:14px"><a class="btn" href="{{ \App\Support\Registers::url('fixed_assets') }}">All assets</a>@if ($canAdd)<a class="btn" href="{{ \App\Support\Registers::url('fixed_assets') }}/new">Add an asset</a>@endif</div>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Asset</th><th>Bought</th><th class="right">Cost</th><th class="right">Depreciation so far</th><th class="right">Net book value</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($sum['rows'] as $a)
            <tr><td><a href="{{ route('records.show', ['register' => 'fixed_assets', 'id' => $a->id]) }}">{{ $a->title }}</a></td><td>{{ $a->data['purchase_date'] ?? '' }}</td><td class="right">{{ $m($a->data['cost'] ?? 0) }}</td><td class="right">{{ $m($a->data['depreciated'] ?? 0) }}</td><td class="right">{{ $m((int) ($a->data['cost'] ?? 0) - (int) ($a->data['depreciated'] ?? 0)) }}</td>
                <td>@if (($a->data['status'] ?? '') === 'disposed')Disposed of @elseif (empty($a->data['purchase_voucher']))Not posted yet @else In service @endif</td></tr>
        @empty
            <tr><td colspan="6" class="muted">No assets yet.</td></tr>
        @endforelse
        <tr><td colspan="2"><strong>In service</strong></td><td class="right"><strong>{{ $m($sum['cost']) }}</strong></td><td class="right"><strong>{{ $m($sum['depreciated']) }}</strong></td><td class="right"><strong>{{ $m($sum['net']) }}</strong></td><td></td></tr>
        </tbody>
    </table>
</div>
<p>Depreciation waiting to be posted up to {{ $sum['through'] }}: <strong>{{ $m($sum['due']) }}</strong>.</p>
@if ($canAdd)
<form method="POST" action="{{ route('accounting.assets.depreciate_all') }}" class="card" style="margin-bottom:14px">@csrf<button class="btn btn-primary" type="submit">Post depreciation for all assets up to {{ $sum['through'] }}</button>
<p class="muted">Straight line, monthly: debit 5800 Depreciation Expense, credit 1590 Accumulated Depreciation. The month of purchase counts as the first month.</p></form>
@endif
@endsection
