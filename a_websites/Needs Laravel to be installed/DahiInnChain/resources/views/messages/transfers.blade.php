{{-- Dahiinn P5.S7 ID-0010 LOCKED R2 --}}
@extends('layouts.app')

@section('title', 'Documents waiting')

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('reg.doc_transfers.index') }}">Document Transfer</a></div>
        <h1>Documents waiting</h1>
    </div>
</div>
@forelse ($groups as $dept => $docs)
    <h3>{{ ucwords(str_replace('_', ' ', $dept)) }} ({{ count($docs) }})</h3>
    @foreach ($docs as $d)
        <div><a href="{{ route('records.show', ['register' => 'doc_transfers', 'id' => $d->id]) }}">{{ $d->title }}</a> - from {{ str_replace('_', ' ', (string) ($d->data['from_dept'] ?? '')) }}, sent {{ $d->data['sent_on'] ?? '' }}</div>
    @endforeach
@empty
    <p class="muted">No document is waiting.</p>
@endforelse
<p class="muted">The receiving department opens the document and presses "Mark received".</p>
@endsection
