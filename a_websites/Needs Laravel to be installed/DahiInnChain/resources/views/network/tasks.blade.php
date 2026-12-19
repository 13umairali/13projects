{{-- Dahiinn P6.S2 ID-0011 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Tasks and points')

@section('content')
<h1>Tasks &amp; points</h1>
@include('network._tabs', ['active' => 'tasks', 'type' => 'account'])
<p>Your points: <strong>{{ $points }}</strong></p>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Task</th><th>Points</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($tasks as $t)
            <tr><td>{{ $t['title'] }}@if ($t['description'] !== '')<div class="muted">{{ $t['description'] }}</div>@endif</td><td>{{ $t['points'] }}</td><td>{{ $t['done_on'] !== '' ? 'Done on ' . $t['done_on'] : 'Open' }}</td></tr>
        @empty
            <tr><td colspan="3" class="muted">No task is open yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<p class="muted">The platform owner checks a task and awards its points.</p>
@endsection
