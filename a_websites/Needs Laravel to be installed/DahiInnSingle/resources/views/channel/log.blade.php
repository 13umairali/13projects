{{-- Dahiinn P7.S1 ID-0009 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Sync log')

@section('content')
<h1>Sync log</h1>
<p class="muted">Every push prepared and every channel booking made, failed or cancelled. Nothing here was sent to a booking site by Dahiinn: pushes are files you upload yourself.</p>
<div class="table-wrap">
    <table class="list">
        <thead><tr><th>When (UTC)</th><th>Channel</th><th>What</th><th>Status</th><th>Dates</th><th>Rows</th><th>Result</th><th>By</th></tr></thead>
        <tbody>
        @forelse ($rows as $l)
            <tr><td>{{ $l->data['at'] ?? '' }}</td><td>{{ $names[$l->data['channel'] ?? ''] ?? '' }}</td><td>{{ ($l->data['direction'] ?? '') === 'push' ? 'Push' : 'Booking' }}</td><td>{{ $l->data['status'] ?? '' }}</td>
                <td>{{ $l->data['from'] ?? '' }}@if (($l->data['to'] ?? '') !== '') to {{ $l->data['to'] }}@endif</td><td>{{ $l->data['rows'] ?? '' }}</td><td>{{ $l->data['message'] ?? '' }}</td><td>{{ $l->data['by'] ?? '' }}</td></tr>
        @empty
            <tr><td colspan="8" class="muted">Nothing yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
