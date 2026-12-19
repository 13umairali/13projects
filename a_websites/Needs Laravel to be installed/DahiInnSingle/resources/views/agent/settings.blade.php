{{-- Dahiinn P10.S1 ID-0008 LOCKED R2 --}}
{{-- Dahiinn P10.S1 ID-0008 LOCKED R1: Assistant settings (owners only) --}}
@extends('layouts.app')

@section('title', 'Assistant settings')

@section('content')
<div class="narrow-wide">
    <div class="head">
        <h1>Assistant settings</h1>
        <a class="btn" href="{{ route('agent') }}">Back to the assistant</a>
    </div>
    <p class="muted">These settings are for your hotel account. Only owners can change them. Every change is written to the audit log.</p>

    <div class="card" style="margin-bottom:14px">
        <p style="margin:0"><strong>Mode:</strong>
            @if ($status['mode'] === 'ai') AI is connected (answers come from Claude). @else Test mode: no AI key is set on the server yet, so answers are the built-in help. @endif
        </p>
        <p class="muted" style="margin:6px 0 0">Used this month: {{ $status['used'] }} of {{ $status['limit'] }} requests.</p>
    </div>

    <form method="POST" action="{{ route('agent.settings.save') }}" class="card">
        @csrf
        @method('PUT')
        <div class="field">
            <label class="check"><input type="checkbox" name="enabled" value="1" @checked($settings['enabled'])> Assistant is switched on for my hotel</label>
        </div>
        <div class="field">
            <label for="agent_name">Name of the assistant</label>
            <input type="text" id="agent_name" name="agent_name" maxlength="40" value="{{ old('agent_name', $settings['agent_name']) }}">
        </div>
        <div class="field">
            <label for="greeting">First line shown in a new chat</label>
            <input type="text" id="greeting" name="greeting" maxlength="300" value="{{ old('greeting', $settings['greeting']) }}">
        </div>
        <div class="field">
            <label for="tone">Tone</label>
            <select id="tone" name="tone">
                @foreach ($tones as $k => $label)
                    <option value="{{ $k }}" @selected(old('tone', $settings['tone']) === $k)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="monthly_limit">Requests allowed per month (whole hotel account)</label>
            <input type="number" id="monthly_limit" name="monthly_limit" min="1" max="{{ \App\Services\AgentService::MAX_LIMIT }}" value="{{ old('monthly_limit', $settings['monthly_limit']) }}">
            <p class="muted" style="margin:4px 0 0">Between 1 and {{ \App\Services\AgentService::MAX_LIMIT }}. When it is used up the assistant stops until next month or until you raise it.</p>
        </div>
        @if ($errors->any())
            <div class="alert"><ul style="margin:0;padding-inline-start:18px">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif
        <button class="btn btn-primary" type="submit">Save settings</button>
    </form>
</div>
@endsection
