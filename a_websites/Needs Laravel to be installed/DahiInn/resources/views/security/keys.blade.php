{{-- Dahiinn P5.S5 ID-0009 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Keys out now')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('reg.key_events.index') }}">Key Events</a></div>
        <h1>Keys out now</h1>
    </div>
</div>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Key</th><th>State</th><th>Given to</th><th>Since</th></tr></thead>
        <tbody>
        @forelse ($keys as $k)
            <tr><td><a href="{{ route('records.show', ['register' => 'key_events', 'id' => $k->id]) }}">{{ $k->data['key_ref'] ?? '' }}</a></td>
                <td>{{ ($k->data['event'] ?? '') === 'lost' ? 'lost' : 'issued' }}</td><td>{{ $k->data['holder'] ?? '' }}</td><td>{{ $k->data['occurred_on'] ?? '' }}</td></tr>
        @empty
            <tr><td colspan="4" class="muted">All keys are back.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<p class="muted">The state comes from the latest event of each key.</p>
@endsection
