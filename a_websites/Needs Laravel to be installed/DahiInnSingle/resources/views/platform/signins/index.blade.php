{{-- Dahiinn P1.S2 ID-0037 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Sign-ins')

@section('content')
<h1>Sign-ins</h1>
@include('platform._nav', ['active' => 'signins'])

<form method="GET" action="{{ route('platform.signins') }}" class="toolbar">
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
        <thead><tr><th>Time (UTC)</th><th>User</th><th>Hotel</th><th>What happened</th><th>IP address</th><th>Browser / system</th><th>Device</th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr>
                <td class="nowrap">{{ $r->created_at }}</td>
                <td><code>{{ $r->user_code }}</code>@if ($r->user_name)<div class="muted">{{ $r->user_name }}</div>@endif</td>
                <td>{{ $r->account_name ?: '-' }}</td>
                <td>{{ $events[$r->event] ?? $r->event }}@if ($r->reason)<div class="muted">{{ $r->reason }}</div>@endif</td>
                <td>{{ $r->ip ?: '-' }}</td>
                <td>{{ $r->browser ?: '-' }} / {{ $r->os ?: '-' }}</td>
                <td>{{ $r->device ?: '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">No sign-ins recorded yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

{{ $rows->links('pagination::bootstrap-4') }}
@endsection
