{{-- Dahiinn P1.S2 ID-0045 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Sign-in history')

@section('content')
@php $exportQuery = array_filter($f, fn ($v) => $v !== ''); @endphp
<div class="head">
    <h1>Sign-in history</h1>
    @if (app(\App\Services\PermissionService::class)->can(auth()->user(), 'login_history', 'export'))
        <a class="btn" href="{{ route('access.history.export', $exportQuery) }}">Download CSV</a>
    @endif
</div>
<p class="muted">Times are UTC. You see your own sign-ins and those of the people ranked below you, inside your property reach.</p>

<form method="GET" action="{{ route('access.history.index') }}" class="toolbar">
    <div class="grow">
        <label for="q">User ID or name</label>
        <input type="search" id="q" name="q" value="{{ $f['q'] }}">
    </div>
    <div>
        <label for="event">What happened</label>
        <select id="event" name="event">
            <option value="">All</option>
            @foreach ($events as $key => $label)
                <option value="{{ $key }}" @selected($f['event'] === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="from">From</label>
        <input type="text" id="from" name="from" value="{{ $f['from'] }}" placeholder="YYYY-MM-DD" maxlength="10">
    </div>
    <div>
        <label for="to">To</label>
        <input type="text" id="to" name="to" value="{{ $f['to'] }}" placeholder="YYYY-MM-DD" maxlength="10">
    </div>
    <div><button class="btn" type="submit">Filter</button></div>
</form>

<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Time (UTC)</th><th>User</th><th>What happened</th><th>IP address</th><th>Browser / system</th><th>Device</th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr>
                <td class="nowrap">{{ $r->created_at }}</td>
                <td><code>{{ $r->user_code }}</code>@if ($r->user_name)<div class="muted">{{ $r->user_name }}</div>@endif</td>
                <td>{{ $events[$r->event] ?? $r->event }}@if ($r->reason)<div class="muted">{{ $r->reason }}</div>@endif</td>
                <td>{{ $r->ip ?: '-' }}</td>
                <td>{{ $r->browser ?: '-' }} / {{ $r->os ?: '-' }}</td>
                <td>{{ $r->device ?: '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">No sign-ins match.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

{{ $rows->links('pagination::bootstrap-4') }}
@endsection
