{{-- Dahiinn P1.S3 ID-0037 LOCKED R8 --}}
@extends('layouts.app')

@section('title', $label)

@section('content')
<div class="head">
    <div>
        <div class="muted"><a href="{{ route('module.show', ['module' => $module]) }}">{{ $moduleTitle }}</a></div>
        <h1>{{ $label }}</h1>
    </div>
    <div class="inline">
        <span class="btn btn-ghost" aria-disabled="true" title="Arrives in sub-phase {{ $phase }}">Open list</span>
        <span class="btn btn-ghost" aria-disabled="true" title="Arrives in sub-phase {{ $phase }}">+ Add new</span>
    </div>
</div>

<div class="card">
    <p>The list and the form of <strong>{{ $label }}</strong> arrive in sub-phase {{ $phase }}.</p>
    <p class="muted" style="margin:0">This page is already protected the way the finished screen will be: it opens only when the section is ticked in Settings, included in the plan and allowed for your role.</p>
</div>
@endsection
