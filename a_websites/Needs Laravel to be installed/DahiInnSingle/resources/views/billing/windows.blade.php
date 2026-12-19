{{-- Dahiinn P2.S5 ID-0013 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Split windows')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'billing']) }}">Billing &amp; Folio</a></div>
        <h1>Split windows</h1>
    </div>
    <div class="inline"><a class="btn" href="{{ \App\Support\Registers::url('folios') }}">Guest Folios</a></div>
</div>
<p class="muted">Window A is the guest. Windows B to D hold charges that someone else pays (a company, a sharing guest). Open a folio to move a charge to another window. Open folios only.</p>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Folio</th>@foreach (\App\Services\BillingService::WINDOWS as $w)<th class="right">Window {{ $w }}</th>@endforeach<th class="right">Owed</th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr>
                <td><a href="{{ route('records.show', ['register' => 'folios', 'id' => $r['id']]) }}">{{ $r['title'] }}</a></td>
                @foreach (\App\Services\BillingService::WINDOWS as $w)<td class="right">{{ \App\Support\Money::format($r['balance'][$w], $currency) }}</td>@endforeach
                <td class="right">{{ \App\Support\Money::format($r['due'], $currency) }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">No open folios.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
