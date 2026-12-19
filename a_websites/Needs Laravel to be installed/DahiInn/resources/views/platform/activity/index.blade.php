{{-- Dahiinn P1.S1 ID-0074 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Activity')

@section('content')
<div class="head">
    <h1>Activity</h1>
    <form class="inline" method="POST" action="{{ route('platform.activity.verify') }}">
        @csrf
        <button class="btn" type="submit">Check that the log was not tampered with</button>
    </form>
</div>
@include('platform._nav', ['active' => 'activity'])

<form method="GET" action="{{ route('platform.activity') }}" class="toolbar">
    <div class="grow">
        <label for="q">Search</label>
        <input type="search" id="q" name="q" value="{{ $q }}" placeholder="Action, hotel or User ID">
    </div>
    <div><button class="btn" type="submit">Filter</button></div>
</form>

<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Time (UTC)</th><th>Action</th><th>Hotel</th><th>User</th><th>Subject</th><th>Details</th><th>IP</th></tr></thead>
        <tbody>
        @forelse ($rows as $row)
            <tr>
                <td class="nowrap">{{ $row->created_at }}</td>
                <td>{{ $row->action }}</td>
                <td>{{ $row->account_name ?: '-' }}</td>
                <td>{{ $row->user_code ?: '-' }}</td>
                <td>{{ $row->subject_type }}</td>
                <td class="muted">{{ \Illuminate\Support\Str::limit((string) $row->details, 110) }}</td>
                <td>{{ $row->ip_address ?: '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">No activity recorded yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

{{ $rows->links('pagination::bootstrap-4') }}
@endsection
