{{-- Dahiinn P3.S5 ID-0014 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Food cost report')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'kitchen']) }}">Kitchen &amp; Restaurant</a></div>
        <h1>Food cost report</h1>
    </div>
</div>
<form method="GET" action="{{ route('kitchen.food_cost') }}" class="card" style="margin-bottom:14px">
    <div class="form-grid">
        <div class="field"><label for="from">From (paid on)</label><input type="date" id="from" name="from" value="{{ $from }}"></div>
        <div class="field"><label for="to">To</label><input type="date" id="to" name="to" value="{{ $to }}"></div>
    </div>
    <div class="savebar"><button class="btn" type="submit">Show</button></div>
</form>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Dish</th><th class="right">Sold</th><th class="right">Revenue</th><th class="right">Cost per portion</th><th class="right">Cost</th><th class="right">Food cost %</th></tr></thead>
        <tbody>
        @forelse ($rep['rows'] as $r)
            <tr>
                <td>{{ $r['name'] }}@if (!$r['recipe']) <span class="muted">(no recipe)</span>@endif</td><td class="right">{{ $r['sold'] }}</td>
                <td class="right">{{ \App\Support\Money::format($r['revenue'], $currency) }}</td><td class="right">{{ \App\Support\Money::format($r['unit_cost'], $currency) }}</td>
                <td class="right">{{ \App\Support\Money::format($r['cost'], $currency) }}</td><td class="right">{{ $r['pct'] === null ? '-' : $r['pct'] . ' %' }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">No paid orders in this period.</td></tr>
        @endforelse
        <tr><td><strong>Total</strong></td><td class="right"><strong>{{ $rep['total']['sold'] }}</strong></td><td class="right"><strong>{{ \App\Support\Money::format($rep['total']['revenue'], $currency) }}</strong></td><td></td>
            <td class="right"><strong>{{ \App\Support\Money::format($rep['total']['cost'], $currency) }}</strong></td><td class="right"><strong>{{ $rep['total']['pct'] === null ? '-' : $rep['total']['pct'] . ' %' }}</strong></td></tr>
        </tbody>
    </table>
</div>
<p>Waste in the period: <strong>{{ \App\Support\Money::format($rep['waste'], $currency) }}</strong>. Tips collected: <strong>{{ \App\Support\Money::format($rep['tips'], $currency) }}</strong> (not counted as revenue). Dishes made with ingredients that were not in stock: <strong>{{ $rep['shortages'] }}</strong>.</p>
<p class="muted">Revenue is the price of the dishes served on orders that were paid in the period. Cost uses the CURRENT last cost of the ingredients in the recipe, so it is an estimate. A dish without a recipe shows a cost of 0.</p>
@endsection
