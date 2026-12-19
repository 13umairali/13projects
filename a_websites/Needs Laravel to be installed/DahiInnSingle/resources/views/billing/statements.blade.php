{{-- Dahiinn P2.S5 ID-0014 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Corporate and agent statements')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'billing']) }}">Billing &amp; Folio</a></div>
        <h1>Corporate / agent statements</h1>
    </div>
</div>
<form method="GET" class="toolbar" style="margin-bottom:12px">
    <div><label for="type">Statement for</label><select id="type" name="type"><option value="corporate" @selected($type === 'corporate')>A corporate account</option><option value="agent" @selected($type === 'agent')>An agent</option></select></div>
    <div class="grow"><label for="account">Account</label><select id="account" name="account"><option value="">Choose</option>@foreach ($choices as $id => $t)<option value="{{ $id }}" @selected($account === (string) $id)>{{ $t }}</option>@endforeach</select></div>
    <div><button class="btn btn-primary" type="submit">Show</button></div>
</form>
<p class="muted">Change the type, press Show, then choose the account from the new list. The statement lists the reservations linked to the account and what is still owed on their folios.</p>
@if ($data)
<div class="card" style="margin-bottom:14px">
    <dl class="facts">
        <dt>{{ $name }}</dt><dd>{{ count($data['rows']) }} reservations</dd>
        <dt>Still owed on the folios</dt><dd>{{ \App\Support\Money::format($data['due'], $currency) }}</dd>
        @if ($type === 'agent')<dt>Commission on these reservations</dt><dd>{{ \App\Support\Money::format($data['commission'], $currency) }}</dd>@endif
    </dl>
</div>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Reservation</th><th>Guest</th><th>Stay</th><th>Folio</th><th class="right">Charges</th><th class="right">Paid</th><th class="right">Owed</th></tr></thead>
        <tbody>
        @forelse ($data['rows'] as $r)
            <tr>
                <td><a href="{{ route('records.show', ['register' => 'reservations', 'id' => $r['id']]) }}">{{ $r['number'] }}</a></td><td>{{ $r['guest'] }}</td><td>{{ $r['in'] }} to {{ $r['out'] }}</td>
                <td>@if ($r['folio'])<a href="{{ route('records.show', ['register' => 'folios', 'id' => $r['folio']]) }}">{{ $r['folio_status'] }}</a>@else - @endif</td>
                <td class="right">{{ \App\Support\Money::format($r['charges'], $currency) }}</td><td class="right">{{ \App\Support\Money::format($r['paid'], $currency) }}</td><td class="right">{{ \App\Support\Money::format($r['due'], $currency) }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">No reservations are linked to this account.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endif
@endsection
