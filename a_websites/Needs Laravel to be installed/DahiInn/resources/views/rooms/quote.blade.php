{{-- Dahiinn P2.S1 ID-0014 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Price check')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'rooms']) }}">Rooms &amp; Rates</a></div>
        <h1>Price check</h1>
    </div>
</div>
<form method="GET" action="{{ route('rooms.quote') }}" class="card">
    <div class="form-grid">
        <div class="field"><label for="room_type">Room type</label>
            <select id="room_type" name="room_type"><option value="">Choose</option>@foreach ($types as $id => $t)<option value="{{ $id }}" @selected(($in['room_type'] ?? '') === (string) $id)>{{ $t }}</option>@endforeach</select></div>
        <div class="field"><label for="rate_plan">Rate plan</label>
            <select id="rate_plan" name="rate_plan"><option value="">No plan</option>@foreach ($plans as $id => $t)<option value="{{ $id }}" @selected(($in['rate_plan'] ?? '') === (string) $id)>{{ $t }}</option>@endforeach</select></div>
        <div class="field"><label for="check_in">Check-in</label><input type="date" id="check_in" name="check_in" value="{{ $in['check_in'] ?? '' }}"></div>
        <div class="field"><label for="check_out">Check-out</label><input type="date" id="check_out" name="check_out" value="{{ $in['check_out'] ?? '' }}"></div>
        <div class="field"><label for="adults">Adults</label><input type="number" id="adults" name="adults" min="1" value="{{ $in['adults'] }}"></div>
        <div class="field"><label for="children">Children</label><input type="number" id="children" name="children" min="0" value="{{ $in['children'] }}"></div>
        <div class="field"><label for="package">Package</label>
            <select id="package" name="package"><option value="">None</option>@foreach ($packages as $id => $t)<option value="{{ $id }}" @selected(($in['package'] ?? '') === (string) $id)>{{ $t }}</option>@endforeach</select></div>
    </div>
    <div class="savebar"><button class="btn btn-primary" type="submit">Work out the price</button></div>
</form>

@if ($result)
    <div class="card" style="margin-top:14px">
        @if (count($result['errors']))
            <h3>This stay cannot be priced</h3>
            <ul>@foreach ($result['errors'] as $e)<li>{{ $e }}</li>@endforeach</ul>
        @else
            <h3>{{ $result['type'] }}@if ($result['plan']) - {{ $result['plan'] }}@endif</h3>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Night</th><th>How the rate was found</th><th class="num">Rate</th></tr></thead>
                    <tbody>
                    @foreach ($result['nights'] as $n)
                        <tr><td>{{ $n['date'] }}</td><td>{{ $n['source'] }}</td><td class="num">{{ \App\Support\Money::format($n['amount'], $currency) }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <dl class="facts">
                <dt>Rooms</dt><dd>{{ \App\Support\Money::format($result['room_total'], $currency) }}</dd>
                <dt>Extra people</dt><dd>{{ \App\Support\Money::format($result['extra_total'], $currency) }}</dd>
                @if ($result['package'])<dt>Package: {{ $result['package'] }}</dt><dd>{{ \App\Support\Money::format($result['package_total'], $currency) }}</dd>@endif
                <dt><strong>Total</strong></dt><dd><strong>{{ \App\Support\Money::format($result['total'], $currency) }}</strong></dd>
            </dl>
            <p class="muted">Taxes and service charges are added in the billing sub-phases. This is a price check only: nothing is booked.</p>
        @endif
    </div>
@endif
@endsection
