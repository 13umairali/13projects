{{-- Dahiinn P4.S3 ID-0014 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Consolidation')

@section('content')
@php $m = fn ($v) => \App\Support\Money::format((int) $v, $currency); @endphp
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'accounting']) }}">Accounting &amp; Finance</a></div>
        <h1>Consolidation</h1>
    </div>
</div>
<form method="GET" action="{{ route('accounting.consolidation') }}" class="card" style="margin-bottom:14px">
    <div class="form-grid"><div class="field"><label for="from">From</label><input type="date" id="from" name="from" value="{{ $co['from'] }}"></div>
    <div class="field"><label for="to">To</label><input type="date" id="to" name="to" value="{{ $co['to'] }}"></div></div>
    <div class="savebar"><button class="btn" type="submit">Show</button></div>
</form>
<p class="muted">Every property you may see, side by side, with the group total. Properties are added together as they are: there are no eliminations between properties.</p>
<h3>Profit &amp; Loss</h3>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Account</th>@foreach ($co['properties'] as $name)<th class="right">{{ $name }}</th>@endforeach<th class="right">Group</th></tr></thead>
        <tbody>
        @foreach (['income' => 'Income', 'expense' => 'Expenses'] as $type => $label)
            <tr><td colspan="{{ count($co['properties']) + 2 }}"><strong>{{ $label }}</strong></td></tr>
            @forelse ($co[$type] as $row)
                <tr><td>{{ $row['account']->title }}</td>@foreach ($co['properties'] as $pid => $name)<td class="right">{{ isset($row['by'][$pid]) ? $m($row['by'][$pid]) : '' }}</td>@endforeach<td class="right">{{ $m($row['total']) }}</td></tr>
            @empty
                <tr><td colspan="{{ count($co['properties']) + 2 }}" class="muted">None in this period.</td></tr>
            @endforelse
            <tr><td><strong>Total {{ strtolower($label) }}</strong></td>@foreach ($co['properties'] as $pid => $name)<td class="right"><strong>{{ $m($co['totals'][$pid][$type]) }}</strong></td>@endforeach<td class="right"><strong>{{ $m($co['group'][$type]) }}</strong></td></tr>
        @endforeach
        <tr><td><strong>Net profit or loss</strong></td>@foreach ($co['properties'] as $pid => $name)<td class="right"><strong>{{ $m($co['totals'][$pid]['net']) }}</strong></td>@endforeach<td class="right"><strong>{{ $m($co['group']['net']) }}</strong></td></tr>
        </tbody>
    </table>
</div>
<h3>Balance Sheet as of {{ $co['to'] }}</h3>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th></th>@foreach ($co['properties'] as $name)<th class="right">{{ $name }}</th>@endforeach<th class="right">Group</th></tr></thead>
        <tbody>
        @foreach (['assets' => 'Assets', 'liabilities' => 'Liabilities', 'equity_total' => 'Equity (with profit to date)'] as $k => $label)
            <tr><td>{{ $label }}</td>@foreach ($co['properties'] as $pid => $name)<td class="right">{{ $m($co['totals'][$pid][$k]) }}</td>@endforeach<td class="right"><strong>{{ $m($co['group'][$k]) }}</strong></td></tr>
        @endforeach
        </tbody>
    </table>
</div>
<p>@if ($co['group']['balanced'])<strong>The group balance sheet balances.</strong>@else<strong>The group balance sheet does NOT balance: please tell support.</strong>@endif</p>
@endsection
