{{-- Dahiinn P11.S1 ID-0044 LOCKED R2 --}}
{{-- Dahiinn P11.S1 ID-0020 LOCKED R1: what was said on one call --}}
@extends('layouts.app')

@section('title', 'Call')

@section('content')
<div class="narrow-wide">
    <div class="head">
        <h1>Call</h1>
        <a class="btn" href="{{ route('agent.phone') }}">Back to Phone</a>
    </div>
    <p class="muted">{{ $d['call']->started_at }} UTC - {{ $d['call']->is_test ? 'test call' : 'call' }} - {{ $d['call']->status }}. The audio is never recorded; this is the written note.</p>
    <div class="card">
        @foreach ($d['turns'] as $t)
            <p style="margin:0 0 8px;overflow-wrap:anywhere;white-space:pre-wrap"><strong>{{ $t->role === 'caller' ? 'Caller' : 'Receptionist' }}:</strong> {{ $t->body }}</p>
        @endforeach
    </div>
</div>
@endsection
