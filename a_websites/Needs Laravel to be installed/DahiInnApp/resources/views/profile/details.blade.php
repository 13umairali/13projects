{{-- Dahiinn P1.S4 ID-0037 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Hotel Details')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => 'profile']) }}">{{ \App\Support\T::module('profile') }}</a></div>
        <h1>Hotel Details</h1>
    </div>
    @if (app(\App\Services\PermissionService::class)->can($user, 'properties', 'view'))<a class="btn" href="{{ route('properties.index') }}">Edit in Chain &amp; Properties</a>@endif
</div>
@if ($acc)
<div class="card">
    <dl class="facts">
        <dt>Hotel or chain</dt><dd>{{ $acc->name }}</dd>
        <dt>Type</dt><dd>{{ $acc->account_type === 'chain' ? 'Chain / group' : 'Independent hotel' }}</dd>
        <dt>Plan</dt><dd>{{ $acc->plan?->name ?? '-' }}</dd>
        <dt>Trial ends</dt><dd>{{ $acc->trial_ends_at ? $fmt->date($acc->trial_ends_at, $user) : '-' }}</dd>
    </dl>
</div>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Property</th><th>Address</th><th>Currency</th><th>Time zone</th></tr></thead>
        <tbody>
        @forelse ($properties as $p)
            <tr><td>{{ $p->name }}</td><td>{{ $p->fullAddress() }}</td><td>{{ $p->currency_code }}</td><td>{{ $p->timezone }}</td></tr>
        @empty
            <tr><td colspan="4" class="muted">No properties yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@else
<div class="card"><p>Open a hotel workspace first.</p></div>
@endif
@endsection
