{{-- Dahiinn P4.S1 ID-0015 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Period closing')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'accounting']) }}">Accounting &amp; Finance</a></div>
        <h1>Period closing</h1>
    </div>
</div>
<div class="card" style="margin-bottom:14px">
    <p>@if ($closed)The books are closed through <strong>{{ $closed }}</strong>: no voucher can be dated on or before that day.@else Nothing is closed yet: vouchers can be dated on any day up to today.@endif</p>
    @if ($canApprove)
    <form method="POST" action="{{ route('accounting.period.close') }}" class="inline">
        @csrf
        <input type="date" name="through" max="{{ $today }}" required aria-label="Close through">
        <input type="text" name="note" placeholder="Note (optional)" maxlength="190" aria-label="Note">
        <button class="btn btn-primary" type="submit" data-confirm="Close the books through this date?">Close the period</button>
    </form>
    @if ($closed)
    <form method="POST" action="{{ route('accounting.period.reopen') }}" class="inline" style="margin-top:10px">@csrf<button class="btn btn-danger" type="submit" data-confirm="Remove the last closing?">Reopen the last closing</button></form>
    @endif
    @else
    <p class="muted">Only a manager can close or reopen a period.</p>
    @endif
</div>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Closed through</th><th>Closed on</th><th>By</th><th>Note</th></tr></thead>
        <tbody>
        @forelse ($locks as $l)
            <tr><td>{{ $l->data['through'] ?? '' }}</td><td>{{ $l->data['on'] ?? '' }}</td><td>{{ $l->data['by'] ?? '' }}</td><td>{{ $l->data['note'] ?? '' }}</td></tr>
        @empty
            <tr><td colspan="4" class="muted">No closings yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
