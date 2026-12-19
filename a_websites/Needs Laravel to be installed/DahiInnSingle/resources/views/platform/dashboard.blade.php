{{-- Dahiinn P1.S1 ID-0066 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Platform console')
@section('is_home', '1')

@section('content')
<div class="head">
    <h1>Platform console</h1>
    <a class="btn btn-primary" href="{{ route('platform.accounts.create') }}">+ Add hotel account</a>
</div>
@include('platform._nav', ['active' => 'dashboard'])

<div class="grid cols-4">
    <div class="card stat"><div class="num">{{ $accountsTotal }}</div><div class="label">Hotel accounts</div></div>
    <div class="card stat"><div class="num">{{ $propertiesTotal }}</div><div class="label">Properties</div></div>
    <div class="card stat"><div class="num">{{ $usersTotal }}</div><div class="label">Logins</div></div>
    <div class="card stat"><div class="num">{{ $plansTotal }}</div><div class="label">Plans</div></div>
</div>

<div class="grid cols-2" style="margin-top:14px">
    <div class="card">
        <h3>Hotel accounts by status</h3>
        @forelse ($accountsByStatus as $status => $count)
            <div style="display:flex;justify-content:space-between;margin-bottom:4px">
                <span><span class="badge badge-{{ $status }}">{{ $status }}</span></span><strong>{{ $count }}</strong>
            </div>
        @empty
            <p class="muted">No hotel accounts yet.</p>
        @endforelse
    </div>

    <div class="card">
        <h3>Trials ending in the next 14 days</h3>
        @forelse ($trialsEnding as $a)
            <div style="display:flex;justify-content:space-between;margin-bottom:4px">
                <a href="{{ route('platform.accounts.show', $a->id) }}">{{ $a->name }}</a>
                <span class="muted">{{ $a->trial_ends_at->format('Y-m-d') }}</span>
            </div>
        @empty
            <p class="muted">None.</p>
        @endforelse
    </div>

    <div class="card">
        <h3>Newest hotel accounts</h3>
        @forelse ($recentAccounts as $a)
            <div style="display:flex;justify-content:space-between;margin-bottom:4px">
                <a href="{{ route('platform.accounts.show', $a->id) }}">{{ $a->name }}</a>
                <span class="muted">{{ $a->account_type }}</span>
            </div>
        @empty
            <p class="muted">None yet.</p>
        @endforelse
    </div>

    <div class="card">
        <h3>Recent activity</h3>
        @forelse ($recentActivity as $row)
            <div style="margin-bottom:4px"><span class="muted">{{ $row->created_at }}</span> {{ $row->action }}</div>
        @empty
            <p class="muted">No activity recorded yet.</p>
        @endforelse
        <p style="margin-top:8px"><a href="{{ route('platform.activity') }}">All activity</a> ({{ $auditRows }} entries)</p>
    </div>
</div>
@endsection
