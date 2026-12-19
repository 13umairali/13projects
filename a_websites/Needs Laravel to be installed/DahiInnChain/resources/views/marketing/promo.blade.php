{{-- Dahiinn P5.S6 ID-0008 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Check a promo code')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('reg.promotions.index') }}">Promotions</a></div>
        <h1>Check a promo code</h1>
    </div>
</div>
<form method="GET" action="{{ route('marketing.promo') }}" style="margin-bottom:14px">
    <input type="text" name="code" value="{{ $code }}" placeholder="Promo code" size="16">
    <input type="text" name="nights" value="{{ $nights }}" size="4" title="Nights">
    <input type="text" name="date" value="{{ $date }}" size="12" title="Day of the stay (year-month-day)">
    <button class="btn btn-primary" type="submit">Check</button>
</form>
@if ($result)
    <div class="card"><strong>{{ $result['ok'] ? 'Valid' : 'Not valid' }}</strong>: {{ $result['message'] }}</div>
@endif
<p class="muted">This only answers whether the code can be used. It does not change any reservation or bill.</p>
@endsection
