{{-- Dahiinn P4.S1 ID-0011 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Bank & Cash Book')

@section('content')
@php $mm = fn ($v) => \App\Support\Money::format((int) $v, $currency); @endphp
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'accounting']) }}">Accounting &amp; Finance</a></div>
        <h1>Bank &amp; Cash Book</h1>
    </div>
    <div class="inline"><a class="btn" href="{{ route('accounting.receipts') }}">Receipts</a><a class="btn" href="{{ route('accounting.payments') }}">Payments</a></div>
</div>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Account</th><th class="right">Balance now</th><th></th></tr></thead>
        <tbody>
        @forelse ($book as $b)
            <tr><td>{{ $b['account']->data['code'] ?? '' }} - {{ $b['account']->data['name'] ?? '' }}</td><td class="right">{{ $mm($b['balance']) }}</td>
                <td class="right"><a class="btn" href="{{ route('accounting.bank_book', ['account' => $b['account']->id]) }}">Open the book</a></td></tr>
        @empty
            <tr><td colspan="3" class="muted">No cash or bank accounts yet. Load the standard chart, or tick "Cash or bank account" on an account.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div style="margin-top:14px">@include('accounting._ledger')</div>
@endsection
