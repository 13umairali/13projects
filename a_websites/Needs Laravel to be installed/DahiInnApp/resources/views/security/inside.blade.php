{{-- Dahiinn P5.S5 ID-0008 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Inside now')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('reg.visitors.index') }}">Visitors</a></div>
        <h1>Inside now</h1>
    </div>
</div>
<h3>Visitors ({{ count($visitors) }})</h3>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Visitor</th><th>Purpose</th><th>Came in</th></tr></thead>
        <tbody>
        @forelse ($visitors as $v)
            <tr><td><a href="{{ route('records.show', ['register' => 'visitors', 'id' => $v->id]) }}">{{ $v->title }}</a></td><td>{{ str_replace('_', ' ', (string) ($v->data['purpose'] ?? '')) }}</td><td>{{ $v->data['time_in'] ?? '' }}</td></tr>
        @empty
            <tr><td colspan="3" class="muted">No visitor is inside.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<h3 style="margin-top:18px">Restricted areas ({{ count($entries) }})</h3>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>Person</th><th>Area</th><th>Came in</th></tr></thead>
        <tbody>
        @forelse ($entries as $e)
            <tr><td><a href="{{ route('records.show', ['register' => 'access_log', 'id' => $e->id]) }}">{{ $e->data['person'] ?? '' }}</a></td><td>{{ str_replace('_', ' ', (string) ($e->data['area'] ?? '')) }}</td><td>{{ $e->data['time_in'] ?? '' }}</td></tr>
        @empty
            <tr><td colspan="3" class="muted">Nobody is inside a restricted area.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
