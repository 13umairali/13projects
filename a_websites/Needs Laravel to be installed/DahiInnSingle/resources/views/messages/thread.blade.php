{{-- Dahiinn P5.S7 ID-0009 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Chat')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('messages.chat') }}">Chat</a></div>
        <h1>{{ $other->name }}</h1>
    </div>
</div>
<div class="card" style="max-width:720px">
    @forelse ($rows as $m)
        @php $mine = (string) ($m->data['from'] ?? '') === (string) $me->id; @endphp
        <div style="margin:8px 0;text-align:{{ $mine ? 'right' : 'left' }}">
            <div class="muted" style="font-size:12px">{{ $mine ? 'You' : $other->name }}, {{ $m->data['sent_at'] ?? '' }}</div>
            <div style="display:inline-block;max-width:80%;padding:8px 12px;border-radius:10px;border:1px solid #8884;white-space:pre-wrap">{{ $m->data['body'] ?? '' }}</div>
        </div>
    @empty
        <p class="muted">No messages yet. Write the first one.</p>
    @endforelse
</div>
<form method="POST" action="{{ route('messages.send', ['id' => $other->id]) }}" style="margin-top:12px;max-width:720px">
    @csrf
    <textarea name="body" rows="3" maxlength="1000" style="width:100%" placeholder="Write a message (up to 1000 characters)"></textarea>
    <button class="btn btn-primary" type="submit">Send</button>
</form>
@endsection
