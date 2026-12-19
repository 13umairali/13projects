{{-- Dahiinn P5.S6 ID-0010 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Segment')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('reg.segments.index') }}">Segments</a></div>
        <h1>{{ $seg->title }}</h1>
    </div>
</div>
<p class="muted">{{ count($members) }} guest(s) match these rules.</p>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Guest</th><th>E-mail</th><th>Phone</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($members as $g)
            <tr><td><a href="{{ route('records.show', ['register' => 'guests', 'id' => $g->id]) }}">{{ $g->title }}</a></td>
                <td>{{ $g->data['email'] ?? '' }}</td><td>{{ $g->data['phone'] ?? '' }}</td><td>{{ $g->data['guest_status'] ?? 'normal' }}</td></tr>
        @empty
            <tr><td colspan="4" class="muted">Nobody matches.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
