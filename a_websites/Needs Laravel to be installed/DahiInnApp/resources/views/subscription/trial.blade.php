{{-- Dahiinn P6.S3 ID-0011 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Trial')

@section('content')
<h1>Trial</h1>
@include('subscription._tabs', ['active' => 'trial'])
<div class="card">
    @if ($sub && $sub->trial_starts_at)
        <p>Trial started: {{ substr((string) $sub->trial_starts_at, 0, 10) }}</p>
        <p>Trial ends: {{ substr((string) $sub->trial_ends_at, 0, 10) }}</p>
        @if ($state['state'] === 'trial')
            <p><strong>{{ $state['days'] }}</strong> days left.</p>
        @elseif ($state['state'] === 'trial_ended')
            <p><strong>The trial ended {{ abs((int) $state['days']) }} days ago.</strong> Choose a plan on the <a href="{{ route('subscription.plan') }}">Plan</a> page.</p>
        @else
            <p>You are on a paid plan now.</p>
        @endif
    @else
        <p class="muted">This hotel account has no trial record.</p>
    @endif
</div>
@endsection
