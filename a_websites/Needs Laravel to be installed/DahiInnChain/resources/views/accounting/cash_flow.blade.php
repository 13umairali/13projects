{{-- Dahiinn P4.S2 ID-0012 LOCKED R2 --}}
@extends('layouts.app')

@section('title', $title)

@section('content')
@php $m = fn ($v) => \App\Support\Money::format((int) $v, $currency); @endphp
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'accounting']) }}">Accounting &amp; Finance</a></div>
        <h1>{{ $title }}</h1>
    </div>
</div>
<form method="GET" action="{{ route($route) }}" class="card" style="margin-bottom:14px">
    <div class="form-grid"><div class="field"><label for="year">Starting year</label><input type="text" id="year" name="year" value="{{ $cf['start'] }}"></div></div>
    <div class="savebar"><button class="btn" type="submit">Show</button></div>
</form>
<p class="muted">Past periods show what really moved in the cash and bank accounts. Future periods use the budgets: income budgets count as cash in and expense budgets as cash out.</p>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Period</th><th>Based on</th><th class="right">Opening</th><th class="right">Cash in</th><th class="right">Cash out</th><th class="right">Closing</th></tr></thead>
        <tbody>
        @foreach ($cf['periods'] as $p)
            <tr><td>{{ $p['label'] }}</td><td>{{ ucfirst($p['source']) }}</td><td class="right">{{ $m($p['opening']) }}</td><td class="right">{{ $m($p['in']) }}</td><td class="right">{{ $m($p['out']) }}</td><td class="right">{{ $m($p['closing']) }}</td></tr>
        @endforeach
        <tr><td colspan="3"><strong>Total</strong></td><td class="right"><strong>{{ $m($cf['in']) }}</strong></td><td class="right"><strong>{{ $m($cf['out']) }}</strong></td><td class="right"><strong>{{ $m($cf['closing']) }}</strong></td></tr>
        </tbody>
    </table>
</div>
@endsection
