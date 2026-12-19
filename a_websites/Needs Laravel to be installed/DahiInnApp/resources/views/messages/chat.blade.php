{{-- Dahiinn P5.S7 ID-0008 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Chat')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('reg.call_log.index') }}">Call Log</a></div>
        <h1>Chat</h1>
    </div>
</div>
<p class="muted">Private messages between two people. Only you and the other person can read a thread. Chat belongs to the property you are working in.</p>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Person</th><th>Unread</th><th>Last message</th></tr></thead>
        <tbody>
        @forelse ($people as $p)
            <tr><td><a href="{{ route('messages.thread', ['id' => $p['user']->id]) }}">{{ $p['user']->name }}</a></td>
                <td>{{ $p['unread'] > 0 ? $p['unread'] : '' }}</td><td>{{ $p['last'] }}</td></tr>
        @empty
            <tr><td colspan="3" class="muted">There is nobody else in this hotel account yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
