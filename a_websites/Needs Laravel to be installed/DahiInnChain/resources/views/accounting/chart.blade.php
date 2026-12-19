{{-- Dahiinn P4.S1 ID-0008 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Chart of accounts')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'accounting']) }}">Accounting &amp; Finance</a></div>
        <h1>Chart of accounts</h1>
    </div>
    <div class="inline"><a class="btn" href="{{ \App\Support\Registers::url('accounts') }}">Open the list of accounts</a></div>
</div>
<div class="card">
    <p>You have <strong>{{ $count }}</strong> accounts. The standard hotel chart has <strong>{{ $standard }}</strong> accounts (cash, bank, receivables, payables, capital, room / food / banquet revenue, and the usual expenses).</p>
    @if ($canAdd)
    <form method="POST" action="{{ route('accounting.chart.seed') }}">@csrf<button class="btn btn-primary" type="submit">Load the standard chart</button></form>
    <p class="muted">Accounts whose code already exists are left alone, so it is safe to press this twice. You can add, rename or switch off accounts in the list afterwards.</p>
    @endif
</div>
@endsection
