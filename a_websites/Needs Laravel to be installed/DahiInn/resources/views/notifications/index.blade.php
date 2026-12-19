{{-- Dahiinn P1.S4 ID-0032 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
<div class="head">
    <h1>Notifications</h1>
    <form method="POST" action="{{ route('notifications.read_all') }}" class="inline">@csrf<button class="btn" type="submit">Mark all as read</button></form>
</div>
<div class="table-wrap">
    <table class="list">
        <tbody>
        @forelse ($rows as $n)
            <tr @class(['unread' => $n->read_at === null])>
                <td style="width:90px"><span class="badge badge-{{ $n->level === 'action' ? 'pending' : ($n->level === 'warn' ? 'blocked' : 'active') }}">{{ $n->level }}</span></td>
                <td>
                    <form method="POST" action="{{ route('notifications.read', ['id' => $n->id]) }}">@csrf<button class="linkbtn" type="submit"><strong>{{ $n->title }}</strong></button></form>
                    @if ($n->body)<div class="muted">{{ $n->body }}</div>@endif
                </td>
                <td class="nowrap muted">{{ $fmt->dateTime($n->created_at, auth()->user(), false) }}</td>
            </tr>
        @empty
            <tr><td class="muted">You have no notifications.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $rows->links('pagination::bootstrap-4') }}
@endsection
