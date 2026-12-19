{{-- Dahiinn P1.S1 ID-0069 LOCKED R1 --}}
@extends('layouts.app')

@section('title', 'Hotel account created')

@section('content')
<h1>Hotel account created</h1>
@include('platform._nav', ['active' => 'accounts'])

<div class="alert alert-warn">Write these login details down now. The password is shown only on this page and cannot be shown again. The owner must change it at the first sign-in.</div>

<div class="card">
    <dl class="facts">
        <dt>Hotel</dt><dd>{{ $account->name }}</dd>
        <dt>First property</dt><dd>{{ $property->name }} ({{ $property->code }})</dd>
        <dt>Trial</dt><dd>{{ $account->trial_starts_at->format('Y-m-d') }} to {{ $account->trial_ends_at->format('Y-m-d') }} (UTC)</dd>
        <dt>Owner User ID</dt><dd><code>{{ $owner->user_code }}</code></dd>
        <dt>Temporary password</dt><dd><code>{{ $password }}</code></dd>
    </dl>
</div>

<p style="margin-top:14px">
    <a class="btn btn-primary" href="{{ route('platform.accounts.show', $account->id) }}">Open the hotel account</a>
    <a class="btn btn-ghost" href="{{ route('platform.accounts.index') }}">Back to the list</a>
</p>
@endsection
