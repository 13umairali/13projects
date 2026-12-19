{{-- Dahiinn P4.S1 ID-0010 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Ledger')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'accounting']) }}">Accounting &amp; Finance</a></div>
        <h1>Ledger</h1>
    </div>
    <div class="inline"><a class="btn" href="{{ route('accounting.trial_balance') }}">Trial balance</a></div>
</div>
@include('accounting._ledger')
@endsection
