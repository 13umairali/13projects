{{-- Dahiinn P11.S1 ID-0038 LOCKED R2 --}}
{{-- Dahiinn P10.S3 ID-0010 LOCKED R1: the person's own Assistant drafts --}}
@extends('layouts.app')

@section('title', 'My drafts')

@section('content')
<div class="narrow-wide">
    <div class="head">
        <h1>My drafts</h1>
        <a class="btn" href="{{ route('agent') }}">Back to the assistant</a>
    </div>
    <p class="muted">The assistant only prepares drafts. A draft is saved into your hotel data only when you press Approve. A waiting draft expires after {{ \App\Services\AgentDraftService::EXPIRES_DAYS }} days.</p>
    @if ($errors->any())
        <div class="alert" role="alert"><ul style="margin:0;padding-inline-start:18px">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    @forelse ($items as $d)
        <div class="card" style="margin-bottom:12px">
            <p style="margin:0"><strong>{{ $d['label'] }}</strong>
                <span class="muted">
                    @if ($d['status'] === 'pending') - waiting for approval
                    @elseif ($d['status'] === 'approved') - approved and saved
                    @elseif ($d['status'] === 'rejected') - rejected
                    @else - {{ $d['status'] }}
                    @endif
                    - {{ $d['created_at'] }} UTC
                </span>
            </p>
            @if ($d['summary'] !== '')<p class="muted" style="margin:4px 0 0">{{ $d['summary'] }}</p>@endif
            <dl style="margin:8px 0;display:grid;grid-template-columns:max-content minmax(0,1fr);gap:2px 12px">
                @foreach ($d['lines'] as $l)<dt class="muted">{{ $l[0] }}</dt><dd style="margin:0;overflow-wrap:anywhere">{{ $l[1] }}</dd>@endforeach
            </dl>
            @if ($d['note'] !== '')<p class="muted" style="margin:0 0 6px">{{ $d['note'] }}@if ($d['url']) <a href="{{ $d['url'] }}">Open the list</a>@endif</p>@endif
            @if ($d['status'] === 'pending')
                <div style="display:flex;gap:8px;flex-wrap:wrap">
                    <form method="POST" action="{{ route('agent.draft.decide', [$d['id'], 'approve']) }}">@csrf<button class="btn btn-primary" type="submit">Approve and save</button></form>
                    <form method="POST" action="{{ route('agent.draft.decide', [$d['id'], 'reject']) }}">@csrf<button class="btn btn-ghost" type="submit">Reject</button></form>
                </div>
            @endif
        </div>
    @empty
        <div class="card"><p class="muted" style="margin:0">No drafts yet. Ask the assistant, for example: remind me to call the plumber tomorrow.</p></div>
    @endforelse
</div>
@endsection
