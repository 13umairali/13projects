{{-- Dahiinn P6.S2 ID-0019 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Referrers')

@section('content')
<h1>Network</h1>
@include('platform._nav', ['active' => 'network'])
@include('platform.network._tabs', ['a' => 'referrals'])
<p class="muted">Each hotel has its own code. Type the code of the hotel (or of the network) that brought it. This is locked after the first payment.</p>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Hotel</th><th>Its code</th><th>Referrer / network code</th><th></th></tr></thead>
        <tbody>
        @foreach ($rows as $a)
            <tr>
                <td>{{ $a->name }}</td><td>{{ $a->code }}</td>
                <td>
                    <input form="f{{ $a->id }}" name="referrer_code" placeholder="Referrer hotel code" value="{{ $a->referred_by_account_id ? ($rows->firstWhere('id', $a->referred_by_account_id)->code ?? '') : '' }}">
                    <input form="f{{ $a->id }}" name="network_code" placeholder="Network code" value="{{ $a->partner_network_id ? (\Illuminate\Support\Facades\DB::table('partner_networks')->where('id', $a->partner_network_id)->value('invite_code') ?? '') : '' }}">
                </td>
                <td><form id="f{{ $a->id }}" method="POST" action="{{ route('platform.network.referrals.set', ['id' => $a->id]) }}">@csrf<button class="btn" type="submit">Save</button></form></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
