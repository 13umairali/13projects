{{-- Dahiinn P3.S5 ID-0011 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Operations overview')

@section('content')
@php $m = fn ($v) => \App\Support\Money::format((int) $v, $currency); @endphp
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('home') }}">Home</a></div>
        <h1>Operations overview</h1>
        <div class="muted">Month so far: {{ $d['from'] }} to {{ $d['to'] }}</div>
    </div>
</div>
@if (isset($d['inventory']))
<div class="card" style="margin-bottom:14px">
    <h3>Stock</h3>
    <div class="table-wrap"><table class="list"><tbody>
        <tr><td>Stock value (quantity x last cost)</td><td class="right">{{ $m($d['inventory']['value']) }}</td></tr>
        <tr><td>Items</td><td class="right">{{ $d['inventory']['items'] }}</td></tr>
        <tr><td>Items at or below the reorder level</td><td class="right">{{ $d['inventory']['low'] }}</td></tr>
        <tr><td>Batches expired or expiring in 30 days</td><td class="right">{{ $d['inventory']['expiring'] }}</td></tr>
    </tbody></table></div>
</div>
@endif
@if (isset($d['purchasing']))
<div class="card" style="margin-bottom:14px">
    <h3>Purchasing</h3>
    <div class="table-wrap"><table class="list"><tbody>
        <tr><td>Owed to suppliers</td><td class="right">{{ $m($d['purchasing']['owed']) }}</td></tr>
        <tr><td>Bills past their due date</td><td class="right">{{ $d['purchasing']['overdue'] }}</td></tr>
        <tr><td>Requests and orders waiting for a decision</td><td class="right">{{ $d['purchasing']['waiting'] }}</td></tr>
        <tr><td>Goods returned to suppliers this month</td><td class="right">{{ $m($d['purchasing']['returns']) }}</td></tr>
    </tbody></table></div>
</div>
@endif
@if (isset($d['kitchen']))
<div class="card" style="margin-bottom:14px">
    <h3>Kitchen &amp; Restaurant</h3>
    <div class="table-wrap"><table class="list"><tbody>
        <tr><td>Food and drink sales (paid orders)</td><td class="right">{{ $m($d['kitchen']['sales']) }}</td></tr>
        <tr><td>Cost of the dishes sold</td><td class="right">{{ $m($d['kitchen']['cost']) }}</td></tr>
        <tr><td>Food cost %</td><td class="right">{{ $d['kitchen']['pct'] === null ? '-' : $d['kitchen']['pct'] . ' %' }}</td></tr>
        <tr><td>Waste</td><td class="right">{{ $m($d['kitchen']['waste']) }}</td></tr>
        <tr><td>Tips collected</td><td class="right">{{ $m($d['kitchen']['tips']) }}</td></tr>
        <tr><td>Open orders now</td><td class="right">{{ $d['kitchen']['open'] }}</td></tr>
    </tbody></table></div>
</div>
@endif
<p class="muted">You see only the parts you are allowed to view. The figures are read live; nothing here can be changed.</p>
@endsection
